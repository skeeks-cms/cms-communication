<?php
/**
 * @link https://cms.skeeks.com/
 * @copyright Copyright (c) 2010 SkeekS
 * @license https://cms.skeeks.com/license/
 */

namespace skeeks\cms\communication\services;

use skeeks\cms\communication\models\CmsCommMessage;
use yii\db\IntegrityException;
use yii\db\Query;

/**
 * One window "Отправить клиенту" sends one message, whatever is pressed twice or repeated after a lost answer: the window
 * carries a key, the key is written in the transaction of the message. A parallel repeat waits for the first one, a later
 * repeat gets the message that is already there. A refused send leaves the key free: the employee corrects the form and
 * sends from the same window. Sends of AI clients have their own keys (CmsCommApiSend).
 */
final class SendOnce
{
    public const TABLE = '{{%cms_comm_send_once}}';

    /** The form field with the key. */
    public const FIELD = 'send_key';

    /** A window nobody would still have open. */
    private const KEEP = 2592000;

    /** A new key for a window that is being opened. */
    public static function key(): string
    {
        return bin2hex(random_bytes(16));
    }

    /**
     * @param callable $send fn(): CmsCommMessage
     * @return array{0: CmsCommMessage, 1: bool} the message; true — it had been made by an earlier request of this window
     * @throws \Throwable whatever $send throws: nothing is sent then
     */
    public static function run(int $userId, string $key, callable $send): array
    {
        if (!preg_match('/^[a-f0-9]{32}$/D', $key)) {
            // A form without the key: opened before the update, or made by another package.
            return [$send(), false];
        }
        $db = CmsCommMessage::getDb();
        $db->createCommand()->delete(self::TABLE, ['<', 'created_at', time() - self::KEEP])->execute();
        $row = ['cms_user_id' => $userId, 'send_key' => $key];
        try {
            $message = $db->transaction(static function () use ($db, $row, $send): CmsCommMessage {
                // A parallel request with the same key waits here until the first one ends.
                $db->createCommand()->insert(self::TABLE, $row + ['created_at' => time()])->execute();
                $message = $send();
                $db->createCommand()->update(self::TABLE, ['cms_comm_message_id' => (int)$message->id], $row)->execute();

                return $message;
            });
        } catch (IntegrityException $e) {
            $id = (new Query())->select('cms_comm_message_id')->from(self::TABLE)->where($row)->scalar($db);
            $made = $id ? CmsCommMessage::findOne((int)$id) : null;
            if (!$made) {
                throw $e;
            }

            return [$made, true];
        }

        return [$message, false];
    }
}
