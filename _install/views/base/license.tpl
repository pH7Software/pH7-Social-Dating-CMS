{include file="inc/header.tpl"}

<h2>{$LANG.license_agreements}</h2>

<p {if !empty($failure)}class="error"{/if}>{$LANG.license_agreements_desc}</p>

<p>
    <iframe title="{$LANG.license_agreements|escape}" src="{$smarty.const.PH7_URL_INSTALL}langs/{$current_lang}/license.html">{$LANG.need_frame}</iframe>
</p>

<form method="post" action="{$smarty.const.PH7_URL_SLUG_INSTALL}license">
    <input type="hidden" name="action_token" value="{$action_token|escape}" />
    <p>
        <input type="checkbox" name="license_agreed" id="license_agreed" required="required" /> <label for="license_agreed">{$LANG.agree_license}</label>
    </p>

    <p>
        <input type="checkbox" name="conform_laws_agreed" id="conform_laws_agreed" required="required" /> <label for="conform_laws_agreed">{$LANG.conform_to_laws}</label>
    </p>

    <p>
        <input type="checkbox" name="responsibilities_agreed" id="responsibilities_agreed" required="required" /> <label for="responsibilities_agreed">{$LANG.responsibilities_agreement}</label>
    </p>

    <p>
        <button type="submit" name="license_agreements_submit" id="next_btn" value="1"
            class="btn btn-primary btn-lg">{$LANG.next}</button>
    </p>
</form>

{include file="inc/footer.tpl"}
