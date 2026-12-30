<?php
/**
 * @link https://cms.skeeks.com/
 * @copyright Copyright (c) 2010 SkeekS
 * @license https://cms.skeeks.com/license/
 */

namespace skeeks\cms\communication\services;

use skeeks\cms\communication\send\SendFile;
use skeeks\cms\models\CmsStorageFile;
use skeeks\cms\models\User;

/**
 * Files of a chat message sent through the API: files the OAuth user uploaded
 * with cms_storage_file_upload. A chat takes any file a person may attach by
 * hand (pictures, videos, documents, archives), except programs, scripts and
 * pages; the type is the content's (finfo), not the name's.
 *
 * Only a storage file of this site uploaded by this user, never a path. The
 * message gets its own copy (BotSend::queue()), so the uploaded file may be
 * removed afterwards.
 */
class AiChatFiles
{
    public const REASON = 'attachment';
    public const MAX_FILES = 10;
    /** The name of these types gets the extension of the content: messengers show them by it. */
    private const EXTENSIONS = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/gif' => 'gif', 'image/webp' => 'webp',
        'video/mp4' => 'mp4', 'video/quicktime' => 'mov', 'video/webm' => 'webm', 'application/pdf' => 'pdf'];
    private const REFUSED_TYPES = '~^(application/(x-(dosexec|msdownload|executable|sharedlib|pie-executable|mach-binary|sh|shellscript|httpd-php|php)|vnd\.microsoft\.portable-executable|javascript|xhtml\+xml)|text/(html|javascript|x-(php|shellscript|msdos-batch|perl|python|script\.python))|image/svg(\+xml)?)$~i';
    private const REFUSED_EXTENSIONS = '~^(php\d?|phtml|phar|pht|html?|xhtml|svg|js|mjs|exe|msi|com|scr|bat|cmd|ps1|vbs|sh|jar|apk|dll|lnk|hta)$~i';

    private User $user;
    private int $siteId;

    public function __construct(User $user, int $siteId)
    {
        $this->user = $user;
        $this->siteId = $siteId;
    }

    /**
     * @param mixed $ids storage file ids in the order of sending
     * @return array[] id, name, mime, size, hash, file (SendFile)
     * @throws AiRefusal
     */
    public function sources($ids): array
    {
        if ($ids === null || $ids === '' || $ids === []) {
            return [];
        }
        if (!is_array($ids)) {
            throw new AiRefusal(self::REASON, 'file_ids — список id файлов из cms_storage_file_upload.');
        }
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (count($ids) > self::MAX_FILES) {
            throw new AiRefusal(self::REASON, 'Не больше '.self::MAX_FILES.' файлов в одном сообщении.');
        }

        return array_map(fn(int $id) => $this->source($id), $ids);
    }

    private function source(int $id): array
    {
        $file = CmsStorageFile::findOne(['id' => $id, 'cms_site_id' => $this->siteId]);
        if (!$file || (int)$file->created_by !== (int)$this->user->id) {
            throw new AiRefusal(self::REASON, 'Файл '.$id.' не найден среди ваших загрузок этого сайта: загрузите его через cms_storage_file_upload.');
        }
        $path = (string)$file->getRootSrc();
        if ($path === '' || !is_file($path)) {
            throw new AiRefusal(self::REASON, 'Файл '.$id.' не найден на диске: загрузите его заново.');
        }
        $size = (int)filesize($path);
        if ($size <= 0 || $size > MailFiles::MAX_SIZE) {
            throw new AiRefusal(self::REASON, 'Файл '.$id.' пустой или больше '.(MailFiles::MAX_SIZE / 1048576).' МБ.');
        }
        $mime = strtolower((string)(new \finfo(FILEINFO_MIME_TYPE))->file($path));
        $original = (string)($file->original_name ?: $file->name ?: 'file');
        $extension = strtolower((string)pathinfo($original, PATHINFO_EXTENSION)) ?: strtolower((string)$file->extension);
        if (preg_match(self::REFUSED_TYPES, $mime) || preg_match(self::REFUSED_EXTENSIONS, $extension)) {
            throw new AiRefusal(self::REASON, 'Файл '.$id.' — программа, скрипт или страница: такие файлы в чат не отправляются.');
        }
        $extension = self::EXTENSIONS[$mime] ?? (preg_match('~^[a-z0-9]{1,10}$~', $extension) ? $extension : 'bin');
        $name = AiDraftFiles::name($original, $extension);

        return ['id' => $id, 'name' => $name, 'mime' => $mime, 'size' => $size, 'hash' => (string)hash_file('sha256', $path),
            'file' => SendFile::path($path, $name, $mime)];
    }
}
