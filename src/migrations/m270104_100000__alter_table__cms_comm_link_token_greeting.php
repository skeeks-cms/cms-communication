<?php

use yii\db\Migration;

/** An invitation to a bot may have a greeting of its own (chat\ChatIdentities::invite()). A repeated run changes nothing. */
class m270104_100000__alter_table__cms_comm_link_token_greeting extends Migration
{
    private const TABLE = '{{%cms_comm_link_token}}';

    public function safeUp()
    {
        if ($this->db->getTableSchema(self::TABLE, true)->getColumn('greeting') === null) {
            $this->addColumn(self::TABLE, 'greeting', $this->string(500)->null()->comment('Приветствие бота для открывшего ссылку; пусто — обычное'));
        }
    }

    public function safeDown()
    {
        if ($this->db->getTableSchema(self::TABLE, true)->getColumn('greeting') !== null) {
            $this->dropColumn(self::TABLE, 'greeting');
        }
    }
}
