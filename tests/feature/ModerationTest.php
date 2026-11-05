<?php

namespace Tests\Feature;

use App\Models\AppealModel;
use App\Models\AuditLogModel;
use App\Models\PostModel;
use App\Models\ReportModel;
use App\Models\SanctionModel;
use CodeIgniter\Shield\Models\UserModel;
use CodeIgniter\Shield\Test\AuthenticationTesting;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

class ModerationTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;
    use AuthenticationTesting;

    protected $migrate = false;

    public function testModerationSanctionsAndAppeals()
    {
        $userModel = model(UserModel::class);
        $user = $userModel->findByCredentials(['email' => 'dimas@kelana.test']);
        $moderator = $userModel->findByCredentials(['email' => 'moderator@kelana.test']);
        $superadmin = $userModel->findByCredentials(['email' => 'superadmin@kelana.test']);

        $postModel = new PostModel();
        $reportModel = new ReportModel();
        $sanctionModel = new SanctionModel();
        $appealModel = new AppealModel();
        $auditLog = new AuditLogModel();

        // 1. User creates a post to be reported
        $postId = $postModel->insert([
            'user_id' => $user->id,
            'caption' => 'Post yang berisi konten tidak pantas untuk diuji',
        ]);

        // 2. User reports the post
        $reportRes = $this->actingAs($moderator)->post('/reports', [
            'content_type' => 'post',
            'content_id'   => $postId,
            'reason'       => 'Spam dan konten tidak pantas',
            'description'  => 'Melanggar aturan komunitas KELANA',
        ]);
        $reportRes->assertStatus(302);

        $report = $reportModel->where('content_id', $postId)->first();
        $this->assertNotNull($report);
        $this->assertSame('open', $report['status']);
        $this->assertNotEmpty($report['content_snapshot']);

        // 3. Duplicate report by same user is rejected
        $dupRes = $this->actingAs($moderator)->post('/reports', [
            'content_type' => 'post',
            'content_id'   => $postId,
            'reason'       => 'Laporan kedua',
        ]);
        $dupRes->assertStatus(302);
        // Ensure count is still 1
        $this->assertSame(1, $reportModel->where('content_id', $postId)->countAllResults());

        // 4. Regular user cannot access /moderator
        $forbiddenRes = $this->actingAs($user)->get('/moderator');
        // Shield redirects on group denied
        $this->assertTrue($forbiddenRes->isRedirect());

        // 5. Moderator applies Sanction Level 1 (Warning + delete content)
        $actionRes = $this->actingAs($moderator)->post("/moderator/reports/{$report['id']}/action", [
            'decision'      => 'warning',
            'decision_note' => 'Konten melanggar pedoman, dihapus dan diberi peringatan.',
        ]);
        $actionRes->assertStatus(302);

        // Assert post was deleted
        $this->assertNull($postModel->find($postId));

        // Assert warning sanction created
        $sanction = $sanctionModel->where('user_id', $user->id)->where('type', 'warning')->first();
        $this->assertNotNull($sanction);

        // Assert audit log recorded
        $auditEntry = $auditLog->where('target_id', $report['id'])->first();
        $this->assertNotNull($auditEntry);
        $this->assertSame('SANCTION_LEVEL_1_WARNING', $auditEntry['action']);

        // 6. Super Admin suspends and decides an appeal
        $suspendId = $sanctionModel->insert([
            'user_id'   => $user->id,
            'report_id' => $report['id'],
            'type'      => 'suspend',
            'days'      => 5,
            'reason'    => 'Pelanggaran berulang',
            'issued_by' => $superadmin->id,
            'end_at'    => date('Y-m-d H:i:s', strtotime('+5 days')),
        ]);

        $appealId = $appealModel->insert([
            'user_id'     => $user->id,
            'sanction_id' => $suspendId,
            'reason'      => 'Saya berjanji tidak akan mengulangi kesalahan.',
            'status'      => 'pending',
        ]);

        // Super Admin approves appeal
        $appealRes = $this->actingAs($superadmin)->post("/admin/appeals/{$appealId}/decide", [
            'decision'      => 'approve',
            'decision_note' => 'Banding diterima atas pertimbangan itikad baik.',
        ]);
        $appealRes->assertStatus(302);

        // Assert sanction was lifted (deleted)
        $this->assertNull($sanctionModel->find($suspendId));

        // Assert audit log recorded approval
        $appealAudit = $auditLog->where('target_type', 'appeal')->where('target_id', $appealId)->first();
        $this->assertNotNull($appealAudit);
        $this->assertSame('APPROVE_APPEAL', $appealAudit['action']);

        // Cleanup
        $reportModel->delete($report['id']);
        if ($sanction) {
            $sanctionModel->delete($sanction['id']);
        }
    }
}
