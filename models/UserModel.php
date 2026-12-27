<?php
class UserModel
{
    private int $id = 0;
    private string $username = '';
    private string $email = '';
    private string $nom = '';
    private string $prenom = '';
    private string $tel = '';
    private string $password = '';
    private string $role = 'user';
    private ?string $avatar = null;
    private string $createdAt = '';

    public function __construct() {}

    public function getId(): int { return $this->id; }
    public function getUsername(): string { return $this->username; }
    public function getEmail(): string { return $this->email; }
    public function getNom(): string { return $this->nom; }
    public function getPrenom(): string { return $this->prenom; }
    public function getTel(): string { return $this->tel; }
    public function getPassword(): string { return $this->password; }
    public function getRole(): string { return $this->role; }
    public function getAvatar(): ?string { return $this->avatar; }
    public function getCreatedAt(): string { return $this->createdAt; }

    public function setId(int $id): void { $this->id = $id; }
    public function setUsername(string $username): void { $this->username = $username; }
    public function setEmail(string $email): void { $this->email = $email; }
    public function setNom(string $v): void { $this->nom = $v; }
    public function setPrenom(string $v): void { $this->prenom = $v; }
    public function setTel(string $v): void { $this->tel = $v; }
    public function setPassword(string $password): void { $this->password = $password; }
    public function setRole(string $role): void { $this->role = $role; }
    public function setAvatar(?string $avatar): void { $this->avatar = ($avatar === '' ? null : $avatar); }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }

    public static function fromArray(array $row): self
    {
        $user = new self();
        $user->setId((int) ($row['id'] ?? 0));
        $user->setUsername((string) ($row['username'] ?? ''));
        $user->setEmail((string) ($row['email'] ?? ''));
        $user->setNom((string) ($row['nom'] ?? ''));
        $user->setPrenom((string) ($row['prenom'] ?? ''));
        $user->setTel((string) ($row['tel'] ?? ''));
        $user->setPassword((string) ($row['password'] ?? ''));
        $user->setRole((string) ($row['role'] ?? 'user'));
        $user->setAvatar($row['avatar'] ?? null);
        $user->setCreatedAt((string) ($row['created_at'] ?? ''));
        return $user;
    }
}
