<?php

namespace Tests\Unit;

use App\Models\StoryModel;
use App\Models\MessageModel;
use CodeIgniter\Test\CIUnitTestCase;

class StoryMessageTest extends CIUnitTestCase
{
    public function testStoryModelCanBeInstantiated()
    {
        $model = new StoryModel();
        $this->assertInstanceOf(StoryModel::class, $model);
        $this->assertEquals('stories', $model->getTable());
    }

    public function testMessageModelCanBeInstantiated()
    {
        $model = new MessageModel();
        $this->assertInstanceOf(MessageModel::class, $model);
        $this->assertEquals('messages', $model->getTable());
    }

    public function testCanMessageSelfIsDenied()
    {
        $model = new MessageModel();
        $result = $model->canMessage(1, 1);
        $this->assertFalse($result['allowed']);
        $this->assertStringContainsString('diri sendiri', $result['reason']);
    }

    public function testStoryExpiredQueryReturnsEmptyForFreshDb()
    {
        $model = new StoryModel();
        $expired = $model->getExpiredStories();
        $this->assertIsArray($expired);
    }

    public function testGetConversationsReturnsArrayForNewUser()
    {
        $model = new MessageModel();
        $result = $model->getConversations(99999);
        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    public function testGetTotalUnreadReturnsZeroForNewUser()
    {
        $model = new MessageModel();
        $count = $model->getTotalUnread(99999);
        $this->assertEquals(0, $count);
    }

    public function testIsRateLimitedReturnsFalseForInactiveUser()
    {
        $model = new MessageModel();
        $this->assertFalse($model->isRateLimited(99999));
    }

    public function testGetThreadReturnsEmptyForNonExistentUsers()
    {
        $model = new MessageModel();
        $result = $model->getThread(99998, 99999);
        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }
}
