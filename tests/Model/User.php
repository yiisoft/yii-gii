<?php

declare(strict_types=1);

namespace Yiisoft\Yii\Gii\Tests\Model;

use Yiisoft\ActiveRecord\ActiveRecord;
use Yiisoft\ActiveRecord\ActiveQueryInterface;
use Yiisoft\Db\Expression\Expression;

final class User extends ActiveRecord
{
    protected int $id;
    protected string $email;
    protected ?string $name = null;
    protected ?string $address = null;
    protected ?int $age = null;
    protected ?int $profile_id = null;
    protected ?float $score = null;
    protected bool $is_verified = false;
    protected \Yiisoft\Db\Expression\Expression|\DateTimeImmutable $created_at;
    protected mixed $lucky_numbers = [1,2,3];

    public function __construct()
    {
        $this->created_at = new Expression('CURRENT_TIMESTAMP', []);
    }

    public function tableName(): string
    {
        return 'user';
    }

    public function getId(): ?int
    {
        return $this->id ?? null;
    }

    public function setId(int $id): void
    {
        $this->set('id', $id);
    }

    public function getEmail(): ?string
    {
        return $this->email ?? null;
    }

    public function setEmail(string $email): void
    {
        $this->email = $email;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): void
    {
        $this->name = $name;
    }

    public function getAddress(): ?string
    {
        return $this->address;
    }

    public function setAddress(?string $address): void
    {
        $this->address = $address;
    }

    public function getAge(): ?int
    {
        return $this->age;
    }

    public function setAge(?int $age): void
    {
        $this->age = $age;
    }

    public function getProfileId(): ?int
    {
        return $this->profile_id;
    }

    public function setProfileId(?int $profile_id): void
    {
        $this->set('profile_id', $profile_id);
    }

    public function getScore(): ?float
    {
        return $this->score;
    }

    public function setScore(?float $score): void
    {
        $this->score = $score;
    }

    public function getIsVerified(): bool
    {
        return $this->is_verified;
    }

    public function setIsVerified(bool $is_verified): void
    {
        $this->is_verified = $is_verified;
    }

    public function getCreatedAt(): null|\Yiisoft\Db\Expression\Expression|\DateTimeImmutable
    {
        return $this->created_at ?? null;
    }

    public function setCreatedAt(\Yiisoft\Db\Expression\Expression|\DateTimeImmutable $created_at): void
    {
        $this->created_at = $created_at;
    }

    public function getLuckyNumbers(): mixed
    {
        return $this->lucky_numbers;
    }

    public function setLuckyNumbers(mixed $lucky_numbers): void
    {
        $this->lucky_numbers = $lucky_numbers;
    }

    public function relationQuery(string $name): ActiveQueryInterface
    {
        return match ($name) {
            'profile' => $this->getProfileQuery(),
            'posts' => $this->getPostsQuery(),
            default => parent::relationQuery($name),
        };
    }

    public function getProfile(): ?UserProfile
    {
        return $this->relation('profile');
    }

    public function getProfileQuery(): ActiveQueryInterface
    {
        return $this->hasOne(UserProfile::class, ['id' => 'profile_id'])->inverseOf('user');
    }

    public function getPosts(): array
    {
        return $this->relation('posts');
    }

    public function getPostsQuery(): ActiveQueryInterface
    {
        return $this->hasMany(Post::class, ['created_by' => 'id'])->inverseOf('createdBy');
    }
}
