<?php
namespace News\Commands;

use CMSMS\CLI\GetOptExt\Command;

abstract class NewsCommand extends Command
{
    private $authenticatedUserId;

    // The host supplies its verified account directly, never through command options.
    final public function setAuthenticatedUserId(int $uid): void
    {
        $this->authenticatedUserId = $uid;
    }

    final public function canRunAs(int $uid): bool
    {
        return $uid > 0 && \check_permission($uid, static::PERMISSION);
    }

    final public function getCliOnlyOptions(): array
    {
        return ['file'];
    }

    final public function handle()
    {
        $uid = $this->authenticatedUserId;
        $this->authenticatedUserId = null;

        if ($uid === null && PHP_SAPI === 'cli') {
            return $this->runNews(1, false);
        }

        if (!$uid || $uid < 1) {
            throw new \DomainException('News requires an authenticated CMSMS account.');
        }
        $user = \UserOperations::get_instance()->LoadUserByID($uid);
        if (!$user || !$user->active || !$user->adminaccess || !$this->canRunAs($uid)) {
            throw new \DomainException('Permission denied for this News command.');
        }
        return $this->runNews($uid, true);
    }

    protected function checkArticleOptions($status, $file)
    {
        if ($file !== null) {
            throw new \DomainException('The file option is only available in CMSCLI.');
        }
        if ($status !== null && !in_array($status, ['draft', 'published'], true)) {
            throw new \DomainException('Expected draft or published status.');
        }
    }

    protected function requireApproval($uid)
    {
        if (!\check_permission($uid, 'Approve News')) {
            throw new \DomainException('Approve News is required for published articles.');
        }
    }

    abstract protected function runNews($uid, $remote);
}
