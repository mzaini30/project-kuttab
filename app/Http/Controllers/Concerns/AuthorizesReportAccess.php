<?php

namespace App\Http\Controllers\Concerns;

use App\Models\User;
use Symfony\Component\HttpFoundation\Response;

trait AuthorizesReportAccess
{
    /**
     * Batasi akses rapot sesuai peran: super admin bebas, tutor hanya
     * siswa yang diampu, orang tua hanya anaknya.
     */
    protected function authorizeStudentAccess(int $studentId): void
    {
        /** @var User|null $user */
        $user = auth()->user();

        abort_unless($user, Response::HTTP_FORBIDDEN);

        if ($user->isSuperAdmin()) {
            return;
        }

        if ($user->isTutor() && $user->taughtStudentIds()->contains($studentId)) {
            return;
        }

        if ($user->isParent() && $user->childrenIds()->contains($studentId)) {
            return;
        }

        abort(Response::HTTP_FORBIDDEN, 'Anda tidak memiliki akses ke rapot ini.');
    }
}
