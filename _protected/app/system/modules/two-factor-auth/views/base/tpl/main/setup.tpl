<div class="center">
    {if $show_key}
        <p>{lang 'To use this, you have first to download a TOTP "Two-Factor Authentication" app such as <a href="%0%">Android</a> and <a href="%1%">iOS</a>.', $authenticator_android_app_url, $authenticator_ios_app_url}</p>
        <p><img src="{qr_core}" alt="Two-Factor authentication QR code" /></p>
        <p>{lang 'Keep an offline copy of your setup key to restore your authenticator if you lose your device. Never share this key.'}</p>
    {/if}
    {if $is_enabled}
        {if !$show_key}
            {{ LinkCoreForm::display(t('Show authenticator QR code'), 'two-factor-auth', 'main', 'setup/' . $mod, ['show_key' => 1], true) }}
        {/if}
        {{ LinkCoreForm::display(t('Back up authenticator setup key'), 'two-factor-auth', 'main', 'setup/' . $mod, ['get_backup_code' => 1], true) }}
    {/if}

    {{ $text = !$is_enabled ? t('Turn On Two-Factor Authentication') : t('Turn Off Two-Factor Authentication') }}
    <div class="bold">
        {{ LinkCoreForm::display(
            $text,
            'two-factor-auth',
            'main',
            'setup/' . $mod,
            ['status' => $is_enabled],
            true
        ) }}
    </div>
</div>
