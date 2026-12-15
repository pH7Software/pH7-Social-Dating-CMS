{include file="inc/header.tpl"}

<h2>{$LANG.finish}</h2>

{include file="inc/errors.tpl"}

{if !empty($welcome_email_warning)}
    <p class="notice" role="status">{$welcome_email_warning|escape}</p>
{/if}

<p>{$LANG.next_steps}</p>

{if !empty($admin_login_email) && !empty($admin_username)}
    <ul>
        <li>{$LANG.admin_url}: <strong>{$smarty.const.PH7_URL_ROOT|escape}{$smarty.const.PH7_ADMIN_MOD|escape}</strong></li>
        <li>{$LANG.admin_login_email}: <strong class="text-info">{$admin_login_email|escape}</strong></li>
        <li>{$LANG.admin_username}: <strong class="text-info">{$admin_username|escape}</strong></li>
    </ul>
{/if}

<form action="{$smarty.const.PH7_URL_SLUG_INSTALL}finish" method="post">
    <input type="hidden" name="action_token" value="{$action_token|escape}" />
    <p>
        <button class="btn btn-primary btn-lg" type="submit" name="confirm_remove_install" value="1" data-confirm="{$LANG.confirm_remove_install_folder_auto|escape}" onclick="return confirm(this.dataset.confirm)">{$LANG.remove_install_folder_auto}</button><br /><br />
        <span class="italic">{$LANG.remove_install_folder}</span>
    </p>
</form>

<p class="links">
    <a href="{$smarty.const.PH7_URL_ROOT|escape}{$smarty.const.PH7_ADMIN_MOD|escape}" target="_blank" rel="noopener">{$LANG.go_your_admin_panel}</a>
    <a href="{$smarty.const.PH7_URL_ROOT|escape}" target="_blank" rel="noopener">{$LANG.go_your_site}</a>
</p>

{include file="inc/footer.tpl"}
