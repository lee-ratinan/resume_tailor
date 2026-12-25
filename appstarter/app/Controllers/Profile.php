<?php

namespace App\Controllers;

use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Account name, password and picture.
 *
 * The browser crops the picture to 600x600 and converts it to WebP (Cropper.js).
 * The server re-encodes what arrives, so the stored file is always a clean
 * 600x600 WebP, also from browsers that cannot write WebP and send PNG instead.
 */
class Profile extends BaseController
{
    private const SIZE = 600;

    public function index()
    {
        return view('profile', ['user' => (new UserModel())->find($this->userId())]);
    }

    public function update()
    {
        $data = $this->posted(['display_name']);
        if (! $this->validateData($data, ['display_name' => ['label' => 'Name', 'rules' => 'required|max_length[100]']])) {
            return $this->backWithErrors($this->validator->getErrors());
        }
        (new UserModel())->update($this->userId(), $data);
        session()->set('display_name', $data['display_name']);

        return redirect()->to('/profile')->with('message', 'Name saved.');
    }

    public function password()
    {
        $ok = $this->validate([
            'password'  => ['label' => 'New password', 'rules' => 'required|min_length[8]|max_length[72]'],
            'password2' => ['label' => 'Repeat new password', 'rules' => 'required|matches[password]', 'errors' => ['matches' => 'The two new passwords do not match.']],
        ]);
        if (! $ok) {
            return redirect()->back()->with('errors', $this->validator->getErrors());
        }
        $model = new UserModel();
        if (! password_verify((string) $this->request->getPost('current_password'), $model->find($this->userId())['password_hash'])) {
            return redirect()->back()->with('error', 'Your current password is wrong.');
        }
        $model->update($this->userId(), ['password_hash' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT)]);
        session()->regenerate(true);

        return redirect()->to('/profile')->with('message', 'Password changed.');
    }

    public function picture()
    {
        $file = self::path((string) (new UserModel())->find($this->userId())['avatar']);
        if (! is_file($file)) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->response->setHeader('Content-Type', 'image/webp')
            ->setHeader('Cache-Control', 'private, max-age=86400')
            ->setBody(file_get_contents($file));
    }

    public function savePicture()
    {
        $file = $this->request->getFile('picture');
        $info = $file && $file->isValid() ? @getimagesize($file->getTempName()) : false;
        // Checking the size first also stops huge images from being decoded.
        if (! $info || $info[0] !== self::SIZE || $info[1] !== self::SIZE || ! in_array($info[2], [IMAGETYPE_WEBP, IMAGETYPE_PNG], true)) {
            return $this->response->setStatusCode(422)->setJSON(['error' => 'The picture could not be read. Choose another one.']);
        }
        $image = @imagecreatefromstring(file_get_contents($file->getTempName()));
        $name = $this->userId() . '-' . bin2hex(random_bytes(8)) . '.webp';
        if (! is_dir(self::path(''))) {
            mkdir(self::path(''), 0775, true);
        }
        if (! $image || ! imagepalettetotruecolor($image) || ! imagewebp($image, self::path($name), 88)) {
            return $this->response->setStatusCode(422)->setJSON(['error' => 'The picture could not be saved. Choose another one.']);
        }
        $this->replacePicture($name);

        return $this->response->setJSON(['url' => avatar_url($name)]);
    }

    public function deletePicture()
    {
        $this->replacePicture(null);

        return redirect()->to('/profile')->with('message', 'Picture removed.');
    }

    private function replacePicture(?string $name): void
    {
        $model = new UserModel();
        $old = $model->find($this->userId())['avatar'];
        $model->update($this->userId(), ['avatar' => $name]);
        session()->set('avatar', $name);
        if ($old && is_file(self::path($old))) {
            unlink(self::path($old));
        }
    }

    private static function path(string $name): string
    {
        return WRITEPATH . 'uploads/avatars/' . $name;
    }
}
