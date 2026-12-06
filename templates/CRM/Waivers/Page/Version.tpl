{* A waiver version, read only (CRM_Waivers_Page_Version). *}
{* {ts} only looks in this extension's translations inside crmScope. *}
{crmScope extensionKey="waivers"}
<div class="crm-block crm-content-block crm-waivers-copy">
  <div class="help">
    {if $version.starts}
      {ts 1=$version.starts|crmDate}Published, in force from %1. It can't be changed: to change the wording, start a new version from this one.{/ts}
    {else}
      {ts}A draft: it can be changed until it has a start date.{/ts}
      <a class="button" href="{$editUrl}">{ts}Edit{/ts}</a>
    {/if}
    <a class="button" href="{$copyUrl}">{ts}New version from this one{/ts}</a>
  </div>
  <h2>{$version.title|escape}</h2>
  {if $version.intro}<p>{$version.intro|escape|nl2br}</p>{/if}
  <ol class="crm-waivers-clauses">
    {foreach from=$clauses key=n item=c}
      <li><strong>{$n}. {$c.title|escape}</strong><p>{$c.text|escape|nl2br}</p></li>
    {/foreach}
  </ol>
  {if $guardianClauses}
    <h3>{ts}For a parent or guardian signing for children{/ts}</h3>
    <ol class="crm-waivers-clauses">
      {foreach from=$guardianClauses key=n item=c}
        <li><strong>{$n}. {$c.title|escape}</strong><p>{$c.text|escape|nl2br}</p></li>
      {/foreach}
    </ol>
  {/if}
  <p><strong>{$version.agreement|escape|nl2br}</strong></p>
  {if $version.starts}
    <p class="crm-waivers-muted">{ts}Text hash (SHA-256):{/ts} <code>{$version.text_hash|escape}</code><br>
      {ts}With the guardian clauses:{/ts} <code>{$version.guardian_text_hash|escape}</code></p>
  {/if}
  <p><a href="{$versionsUrl}">{ts}All versions of this waiver{/ts}</a></p>
</div>
{/crmScope}
