<?php

/**
 * @title          Video Design Core Class
 *
 * @desc           Class supports the viewing of videos in HTML5.
 *
 * @author         Pierre-Henry Soria <hello@ph7builder.com>
 * @copyright      (c) 2012-2022, Pierre-Henry Soria. All Rights Reserved.
 * @license        MIT License; See LICENSE.md and COPYRIGHT.md in the root directory.
 *
 * @version        1.3
 *
 * @history        01/13/2013 -Removed support Ogg Theora Vorbis | We do not support Ogg more, because now the WebM format is preferable and is now compatible with almost all browsers.
 * @history        03/29/2013 -Adding "video not found", if the requested video is not found on the server.
 */

declare(strict_types=1);

namespace PH7;

use PH7\Framework\Date\Various;
use PH7\Framework\Mvc\Model\DbConfig;
use PH7\Framework\Mvc\Router\Uri;
use PH7\Framework\Pattern\Statik;
use PH7\Framework\Str\Str;
use PH7\Framework\Video\Api as VideoApi;
use PH7\Framework\Video\InvalidApiProviderException;

class VideoDesignCore
{
    /**
     * @internal Import the trait to set the class static.
     * The trait sets constructor/clone private to prevent instantiation.
     */
    use Statik;
    public const PREVIEW_MEDIA_MODE = 'preview';
    public const MOVIE_MEDIA_MODE = 'movie';

    private const WEBM_EXT = '.webm';
    private const MP4_EXT = '.mp4';

    /**
     * Generates HTML contents Video.
     *
     * @param string     $sMedia  type of the media ('preview' or 'movie')
     * @param int|string $mWidth  Could be `400` or '100%'
     * @param int|string $mHeight Could be `600` or '100%'
     */
    public static function generate(\stdClass $oData, string $sMedia = self::MOVIE_MEDIA_MODE, $mWidth = 600, $mHeight = 400): void
    {
        $sDurationTag = '<div class="video_duration">' . Various::secToTime($oData->duration) . '</div>';
        $sEscapedTitle = escape($oData->title);

        if ((new VideoCore())->isApi($oData->file)) {
            try {
                $oVideo = (new VideoApi())->getMeta($oData->file, $sMedia, $mWidth, $mHeight);

                if ($sMedia === self::PREVIEW_MEDIA_MODE) {
                    $oStr = new Str();
                    $sPreviewUrl = trim((string)$oVideo);
                    if ($sPreviewUrl === '') {
                        $sPreviewUrl = PH7_URL_TPL . PH7_TPL_NAME . PH7_SH . PH7_IMG .
                            'icon/' . UserDesignCore::NONE_IMG_FILENAME;
                    }

                    echo $sDurationTag, '<a href="', $oStr->escapeAttribute($oData->file),
                    '" title="', $oStr->escapeAttribute($oData->title),
                    '" data-popup="frame-video"><img src="', $oStr->escapeAttribute($sPreviewUrl),
                    '" alt="', $oStr->escapeAttribute($oData->title),
                    '" title="', $oStr->escapeAttribute($oData->title), '" /></a>';
                } else {
                    echo $oVideo;
                }
            } catch (InvalidApiProviderException $oE) {
                echo escape($oE->getMessage());
            }
        } else {
            $sVideoFile1 = $oData->file . self::WEBM_EXT;
            $sVideoFile2 = $oData->file . self::MP4_EXT;
            $sVidPath1 = ProtectedMediaCore::getFilePath('video', $oData->username, (int)$oData->albumId, $sVideoFile1);
            $sVidPath2 = ProtectedMediaCore::getFilePath('video', $oData->username, (int)$oData->albumId, $sVideoFile2);

            // If the video is not found on the server, we show a video that shows an appropriate message.
            if ($sVidPath1 === false || $sVidPath2 === false) {
                $sVideoUrl1 = PH7_URL_DATA_SYS_MOD . 'video/not_found.webm';
                $sVideoUrl2 = PH7_URL_DATA_SYS_MOD . 'video/not_found.mp4';
            } else {
                $sVideoUrl1 = Uri::get('video', 'main', 'media', "$oData->username,$oData->albumId,$sVideoFile1");
                $sVideoUrl2 = Uri::get('video', 'main', 'media', "$oData->username,$oData->albumId,$sVideoFile2");
            }

            $sThumbName = pathinfo($oData->thumb, PATHINFO_FILENAME);
            $sThumbExt = pathinfo($oData->thumb, PATHINFO_EXTENSION);
            if (ProtectedMediaCore::getFilePath('video', $oData->username, (int)$oData->albumId, $oData->thumb) !== false) {
                $aThumb = ['', '-1', '-2', '-3', '-4'];
                shuffle($aThumb);
                $sThumbFilename = $sThumbName . $aThumb[0] . PH7_DOT . $sThumbExt;
                $sThumbUrl = Uri::get('video', 'main', 'media', "$oData->username,$oData->albumId,$sThumbFilename");
            } else {
                $sThumbUrl = PH7_URL_TPL . PH7_TPL_NAME . PH7_SH . PH7_IMG . 'icon/' . UserDesignCore::NONE_IMG_FILENAME;
            }

            $oStr = new Str();
            $sThumbUrl = $oStr->escapeAttribute($sThumbUrl);
            $sVideoUrl1 = $oStr->escapeAttribute($sVideoUrl1);
            $sVideoUrl2 = $oStr->escapeAttribute($sVideoUrl2);
            $sParam = self::isAutoplayVideo($sMedia) ? 'autoplay="autoplay"' : '';
            $sVideoTag = '
            <video poster="' . $sThumbUrl . '" width="' . $mWidth . '" height="' . $mHeight . '" controls="controls" ' . $sParam . '>
                <source src="' . $sVideoUrl1 . '" type="video/webm" />
                <source src="' . $sVideoUrl2 . '" type="video/mp4" />
                ' . t('Your browser is obsolete. Please use a browser that supports HTML5.') . '
            </video>
            <div class="center">
                <button class="bold btn btn-default btn-sm" onclick="Video.playPause()">' . t('Play/Pause') . '</button>
                <button class="btn btn-default btn-sm" onclick="Video.bigSize()">' . t('Big') . '</button>
                <button class="btn btn-default btn-sm" onclick="Video.normalSize()">' . t('Normal') . '</button>
                <button class="btn btn-default btn-sm" onclick="Video.smallSize()">' . t('Small') . '</button>
            </div>';

            if ($sMedia === self::PREVIEW_MEDIA_MODE) {
                echo $sDurationTag, '<a href="#watch', $oData->videoId, '" title="', $sEscapedTitle, '" data-popup="video"><img src="', $sThumbUrl, '" alt="', $sEscapedTitle, '" title="', $sEscapedTitle, '" /></a>
                <div class="hidden"><div id="watch', $oData->videoId, '">', $sVideoTag, '</div></div>';
            } else {
                echo $sVideoTag;
            }
        }
    }

    private static function isAutoplayVideo(string $sMedia): bool
    {
        return $sMedia === self::MOVIE_MEDIA_MODE && DbConfig::getSetting('autoplayVideo');
    }
}
