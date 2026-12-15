{if !empty($errors)}
    <div class="error" role="alert">
        {section name=key loop=$errors}
            <p>{$errors[key]}</p>
        {/section}
    </div>
{/if}
