<?php
require_once dirname(__DIR__) . '/classes/AdminClass.php';
require_once dirname(__DIR__) . '/classes/SecurityClass.php';
require_once dirname(__DIR__) . '/classes/UserClass.php';

class AdminController
{
    private AdminClass $admin;
    private SecurityClass $security;

    public function __construct()
    {
        $this->admin = new AdminClass();
        $this->security = new SecurityClass();
    }

    public function dashboard(): array
    {
        return [
            'stats'  => $this->admin->getStats(),
            'months' => $this->admin->getMonths(),
            'top'    => $this->admin->getTopModels(),
            'viewed' => $this->admin->getMostViewed(),
            'recent' => $this->admin->getRecentOrders(),
            'mix'    => $this->admin->getRequestMix(),
        ];
    }

    public function log(int $adminId, string $action, ?string $type = null, ?int $id = null, ?string $details = null): void
    {
        $this->security->logAdminAction($adminId, $action, get_ip(), $type, $id, $details);
    }

    public function logs(): array
    {
        return ['actions' => $this->security->getLogs(), 'failed' => $this->security->getFailedLogins()];
    }

    public function clients(string $search): array
    {
        return (new UserClass())->listClients(mb_substr($search, 0, 60));
    }

    public function setUserStatus(int $userId, string $op): bool
    {
        return in_array($op, ['suspend', 'activate'], true) && (new UserClass())->setStatus($userId, $op === 'suspend' ? 'suspended' : 'active');
    }
}
