<?php
/**
 * @link https://cms.skeeks.com/
 * @copyright Copyright (c) 2010 SkeekS
 * @license https://cms.skeeks.com/license/
 */

namespace skeeks\cms\communication\chat;

use skeeks\cms\communication\bot\Bots;
use skeeks\cms\communication\models\CmsCommConnection;
use skeeks\cms\communication\models\CmsCommLinkToken;
use skeeks\cms\communication\services\CrmRecords;

/**
 * Invitations to bots made by the site itself, not by an employee: a person has left a request and is offered to wait for the answer in a messenger. For other
 * packages: they ask by class_exists() and know nothing of connections and drivers.
 *
 * The link is a key to the record. Give it only to the person whose record it is, keep what issue() returned and ask state() by the ids: every issue() makes new keys.
 */
final class Invitations
{
    /**
     * One link for every messenger that has a working bot of the site; [] — there is none, or this installation does not receive messages of bots.
     *
     * @return array[] id, channel, title (the messenger), url
     */
    public static function issue(int $siteId, string $type, int $id, ?string $greeting = null): array
    {
        if (!\Yii::$app->has('communication') || !Bots::canReceive()) {
            return [];
        }
        $titles = Bots::channels();
        $result = [];
        foreach (CmsCommConnection::find()->andWhere(['cms_site_id' => $siteId, 'is_active' => 1, 'driver' => array_keys(Bots::drivers())])->orderBy(['id' => SORT_ASC])->all() as $connection) {
            $channel = Bots::drivers()[(string)$connection->driver]::channel();
            if (isset($result[$channel])) {
                continue;
            }
            try {
                // A bot without a name in the messenger has no links: no key is made for it.
                if (Bots::driver($connection)->startLink('x') === null) {
                    continue;
                }
                $made = ChatIdentities::invite($connection, $type, $id, null, $greeting);
            } catch (\RuntimeException $e) {
                // Its settings cannot be read: the others still work. The message may hold them.
                \Yii::warning('Бот №'.(int)$connection->id.': приглашение не сделано, '.get_class($e), 'communication/bot');
                continue;
            }
            $result[$channel] = ['id' => (int)$made['token']->id, 'channel' => $channel, 'title' => $titles[$channel] ?? $channel, 'url' => (string)$made['url']];
        }

        return array_values($result);
    }

    /**
     * Which of the invitations have been opened: id => true.
     *
     * @param int[] $ids
     */
    public static function opened(array $ids): array
    {
        return $ids ? array_fill_keys(array_map('intval', CmsCommLinkToken::find()->select('id')->andWhere(['id' => array_map('intval', $ids)])->andWhere(['not', ['used_at' => null]])->column()), true) : [];
    }

    /**
     * What has become of the invitations the site has made for a record: messenger title => opened or not yet. For the card of the record.
     *
     * @return array<string,bool>
     */
    public static function of(string $type, int $id): array
    {
        $rows = CmsCommLinkToken::find()->alias('t')->select(['c.driver', 't.used_at'])->innerJoin(['c' => CmsCommConnection::tableName()], 'c.id = t.cms_comm_connection_id')
            ->andWhere(['t.purpose' => CmsCommLinkToken::PURPOSE_LINK_RECORD, 't.model_code' => CrmRecords::codeOf($type), 't.model_id' => $id, 't.created_by' => null])->orderBy(['t.id' => SORT_ASC])->asArray()->all();
        $drivers = Bots::drivers();
        $result = [];
        foreach ($rows as $row) {
            if (isset($drivers[$row['driver']])) {
                $title = $drivers[$row['driver']]::title();
                $result[$title] = ($result[$title] ?? false) || $row['used_at'] !== null;
            }
        }

        return $result;
    }
}
