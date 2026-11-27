<?php

namespace App\Services\Implementations;

use App\Enums\RoleEnum;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\Contracts\UserServiceInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class UserService implements UserServiceInterface
{
    public function __construct(private UserRepositoryInterface $userRepository) {}

    public function updateAuthenticatedUser(int $userId, array $data): User
    {
        // Only a real uploaded file can change the image; anything else is ignored.
        if (array_key_exists('user_image_url', $data) && ! $data['user_image_url'] instanceof UploadedFile) {
            unset($data['user_image_url']);
        }

        if (isset($data['user_image_url'])) {

            $user = $this->userRepository->find($userId);

            if ($user->user_image_url) {
                Storage::disk('public')->delete($user->user_image_url);
            }

            $data['user_image_url'] = $data['user_image_url']->store('images/user', 'public');
        }

        return $this->userRepository->updateById($userId, $data);
    }

    public function create(array $data): User
    {
        // Public sign-ups are always plain users, whatever the request says.
        $data['role'] = RoleEnum::USER->value;

        if (isset($data['user_image'])) {
            $data['user_image_url'] = $data['user_image']
                ->store('images/user', 'public');

            unset($data['user_image']);
        }

        return $this->userRepository->create($data);
    }

    public function find(int $id): User
    {
        return $this->userRepository->find($id);
    }

    public function userHasDeleteRequest(int $userId): bool
    {
        return $this->userRepository->userHasDeleteRequest($userId);
    }
}
