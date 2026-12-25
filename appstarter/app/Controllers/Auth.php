<?php

namespace App\Controllers;

use App\Models\UserModel;

class Auth extends BaseController
{
    public function login()
    {
        return session('user_id') ? redirect()->to('/') : view('auth/login');
    }

    public function attempt()
    {
        // Slows down password guessing: 10 tries a minute from one address.
        if (! service('throttler')->check('login-' . md5($this->request->getIPAddress()), 10, MINUTE)) {
            return redirect()->back()->withInput()->with('error', 'Too many tries. Wait a minute, then log in again.');
        }
        $post = $this->posted(['username']);
        $user = (new UserModel())->where('username', strtolower((string) $post['username']))->first();
        if (! $user || ! password_verify((string) $this->request->getPost('password'), $user['password_hash'])) {
            return redirect()->back()->withInput()->with('error', 'Wrong username or password.');
        }
        $this->startSession($user);

        return redirect()->to('/');
    }

    public function register()
    {
        return session('user_id') ? redirect()->to('/') : view('auth/register');
    }

    public function create()
    {
        $data = $this->posted(['username', 'display_name']);
        $data['username'] = strtolower((string) $data['username']);
        $data['password'] = (string) $this->request->getPost('password');
        $data['password2'] = (string) $this->request->getPost('password2');
        $ok = $this->validateData($data, [
            'username'     => ['label' => 'Username', 'rules' => 'required|min_length[3]|max_length[50]|alpha_dash|is_unique[users.username]', 'errors' => ['is_unique' => 'That username is taken.']],
            'display_name' => ['label' => 'Name', 'rules' => 'required|max_length[100]'],
            'password'     => ['label' => 'Password', 'rules' => 'required|min_length[8]|max_length[72]'],
            'password2'    => ['label' => 'Repeat password', 'rules' => 'required|matches[password]', 'errors' => ['matches' => 'The two passwords do not match.']],
        ]);
        if (! $ok) {
            return $this->backWithErrors($this->validator->getErrors());
        }
        $model = new UserModel();
        $id = $model->insert([
            'username'      => $data['username'],
            'display_name'  => $data['display_name'],
            'password_hash' => password_hash($data['password'], PASSWORD_DEFAULT),
        ]);
        $this->startSession($model->find($id));

        return redirect()->to('/')->with('message', 'Your account is ready. Start with your master data.');
    }

    public function logout()
    {
        session()->destroy();

        return redirect()->to('/login');
    }

    private function startSession(array $user): void
    {
        session()->regenerate(true);
        session()->set(['user_id' => (int) $user['id'], 'display_name' => $user['display_name'], 'avatar' => $user['avatar']]);
    }
}
