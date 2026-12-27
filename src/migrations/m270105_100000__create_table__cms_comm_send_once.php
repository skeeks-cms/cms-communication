<?php

use yii\db\Migration;

/**
 * One window "Отправить клиенту" sends once (services\SendOnce): a row per window key of an employee, written in the
 * transaction of the message. A repeated run changes nothing.
 */
class m270105_100000__create_table__cms_comm_send_once extends Migration
{
    private const TABLE = '{{%cms_comm_send_once}}';

    public function safeUp()
    {
        if ($this->db->getTableSchema(self::TABLE, true) !== null) {
            return;
        }
        $this->createTable(self::TABLE, [
            'id' => $this->primaryKey(),
            'created_at' => $this->integer()->notNull(),
            'cms_user_id' => $this->integer()->notNull(),
            'send_key' => $this->string(40)->notNull()->comment('Ключ окна отправки'),
            'cms_comm_message_id' => $this->integer()->null()->comment('Созданное сообщение'),
        ], $this->db->driverName === 'mysql' ? 'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE=InnoDB' : null);
        $this->createIndex('cms_comm_send_once__key', self::TABLE, ['cms_user_id', 'send_key'], true);
        $this->createIndex('cms_comm_send_once__created_at', self::TABLE, ['created_at']);
        $this->addForeignKey('cms_comm_send_once__cms_user_id', self::TABLE, 'cms_user_id', '{{%cms_user}}', 'id', 'CASCADE', 'CASCADE');
        $this->addForeignKey('cms_comm_send_once__cms_comm_message_id', self::TABLE, 'cms_comm_message_id', '{{%cms_comm_message}}', 'id', 'SET NULL', 'CASCADE');
    }

    public function safeDown()
    {
        if ($this->db->getTableSchema(self::TABLE, true) !== null) {
            $this->dropTable(self::TABLE);
        }
    }
}
