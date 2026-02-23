<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use App\Jobs\SendActivationEmail;
use App\Models\User;
use App\Models\Role;

class RegisterController extends Controller
{
  public function register(Request $request)
  {
    $data = $request->only(
      'name',
      'username',
      'email',
      'password',
      'password_confirmation',
      'confirm_password',
      'phone_number'
    );

    // Some frontend clients still send confirm_password, normalize it.
    if (empty($data['password_confirmation']) && !empty($data['confirm_password'])) {
      $data['password_confirmation'] = $data['confirm_password'];
    }

    $rule = [
      'name' => ['nullable', 'string', 'max:255'],
      'email' => ['required', 'email', 'max:255', 'unique:users'],
      'username' => ['nullable', 'string', 'min:5', 'max:60', 'regex:/^\S*$/', 'unique:users'],
      'password' => ['required', 'confirmed', 'min:8', 'regex:/^.*(?=.{3,})(?=.*[a-zA-Z])(?=.*[0-9])(?=.*[\W]).*$/'],
      'phone_number' => ['nullable', 'string', 'max:20'],
    ];
    $validation_message = [
      'username.regex' => 'The username field must not contain spaces.',
      'password.regex' => 'Passwords must contain at least: 1 lowercase letter, 1 uppercase letter, 1 number, and 1 symbol (such as !, @, $, #, ^, etc).'
    ];

    $validator = Validator::make($data, $rule, $validation_message);

    if ($validator->fails()) {
      return response()->json([
        'status' => 'error',
        'error' => $validator->messages(),
      ], 422);
    }

    try {
      DB::beginTransaction();

      $username = $data['username'] ?? $this->generateUsername(
        $data['name'] ?? null,
        $data['email']
      );

      $user = User::create([
        'name' => $data['name'] ?? null,
        'username' => $username,
        'email' => $data["email"],
        'password' => Hash::make($data["password"]),
        'phone_number' => $data['phone_number'] ?? null,
        'role_id' => Role::where('name', User::ROLE_USER)->first()->id,
      ]);

      $role = Role::find($user->role_id);
      $user->role = $role->name;

      SendActivationEmail::dispatch($user);

      DB::commit();

      return response()->json([
        'status' => 'success',
        'message' => 'User registered successfully, please check your email for verification.',
        'data' => $user,
      ], 201);
    } catch (ValidationException $e) {
      return response()->json([
        'status' => 'error',
        'message' => $e->errors()
      ], 422);
    } catch (\Exception $e) {
      return response()->json([
        'status' => 'error',
        'message' => $e->getMessage()
      ], 500);
    }
  }

  private function generateUsername(?string $name, string $email): string
  {
    $base = $name
      ? preg_replace('/[^a-z0-9]/i', '', Str::lower($name))
      : Str::lower(Str::before($email, '@'));

    if (empty($base)) {
      $base = 'user';
    }

    $base = substr($base, 0, 30); // keep base reasonably short for suffixing

    if (strlen($base) < 5) {
      $base = str_pad($base, 5, '0');
    }

    $candidate = $base;
    $suffix = 1;

    while (User::where('username', $candidate)->exists()) {
      $candidate = $base . $suffix;
      $suffix++;
    }

    return $candidate;
  }
}
