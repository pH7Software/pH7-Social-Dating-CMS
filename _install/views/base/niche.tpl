{include file="inc/header.tpl"}

<h2>{$LANG.niche}</h2>

{include file="inc/errors.tpl"}

<form class="presets" method="post" action="{$smarty.const.PH7_URL_SLUG_INSTALL}niche">
    <input type="hidden" name="action_token" value="{$action_token|escape}" />
    <section>
        <h3>{$LANG.social_dating_niche}</h3>
        <p class="img_thumb">
            <img
                src="{$smarty.const.PH7_URL_ROOT}templates/themes/base/img/preview.png"
                alt=""
            />
        </p>
        <p class="bold">{$LANG.base_niche_desc}</p>
        <p>
            <button type="submit" name="niche_submit" value="base" class="btn btn-primary btn-lg">{$LANG.go_social_dating}</button>
        </p>
    </section>

    <section>
        <h3>{$LANG.social_niche}</h3>
        <p class="img_thumb">
            <img
                src="{$smarty.const.PH7_URL_ROOT}templates/themes/zendate/img/preview.png"
                alt=""
            />
        </p>
        <p class="bold">{$LANG.zendate_niche_desc}</p>
        <p>
            <button type="submit" name="niche_submit" value="zendate" class="btn btn-primary btn-lg">{$LANG.go_social}</button>
        </p>
    </section>

    <section>
        <h3>{$LANG.dating_niche}</h3>
        <p class="img_thumb">
            <img
                src="{$smarty.const.PH7_URL_ROOT}templates/themes/datelove/img/preview.png"
                alt=""
            />
        </p>
        <p class="bold">
            {$LANG.datelove_niche_desc}
        </p>
        <p>
            <button type="submit" name="niche_submit" value="datelove" class="btn btn-primary btn-lg">{$LANG.go_dating}</button>
        </p>
    </section>

</form>
<p class="small">{$LANG.note_able_to_change_niche_settings_later}</p>

{include file="inc/footer.tpl"}
