<details class="s_bMarg" data-launch-readiness="{{ $design->url(PH7_ADMIN_MOD, 'main', 'index') }}">
    <summary>{lang 'Launch readiness'}</summary>

    <ul>
        <li>{lang 'Web server PHP version: %0%', $launch_php_version}</li>
        {if $launch_installer_exists}
            <li>{lang 'The installer directory still exists. Remove _install before you go live.'}</li>
        {else}
            <li>{lang 'The installer directory has been removed.'}</li>
        {/if}
    </ul>
    <p>
        {lang 'Run this command from the root of the configured installation for database, cron configuration, mail transport and writable path checks.'}
        <br /><code>php _tools/cli/ph7cms health:report</code>
    </p>

    <fieldset>
        <legend>{lang 'Checks to confirm yourself'}</legend>
        <p>{lang 'Use a test account and a separate staging environment. Selections are saved in this browser when storage is available.'}</p>
        <ul>
            <li><label><input type="checkbox" value="mail" /> {lang 'I received a registration or password reset email.'}</label></li>
            <li><label><input type="checkbox" value="cron" /> {lang 'I verified the scheduled jobs ran successfully.'}</label></li>
            <li><label><input type="checkbox" value="restore" /> {lang 'I restored a backup into a separate environment.'}</label></li>
        </ul>
    </fieldset>

    <p><a href="https://github.com/pH7Software/pH7-Social-Dating-CMS/blob/20.x/docs/LAUNCH_CHECKLIST.md">{lang 'Read the full launch checklist'}</a></p>
</details>
