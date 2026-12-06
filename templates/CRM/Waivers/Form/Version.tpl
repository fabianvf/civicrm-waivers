{* Writing a waiver's wording (CRM_Waivers_Form_Version). *}
{* {ts} only looks in this extension's translations inside crmScope. *}
{crmScope extensionKey="waivers"}
<div class="crm-block crm-form-block crm-waivers-version-form">
  {if $published}
    <div class="help">
      {ts 1=$version.starts|crmDate}Published, in force from %1. It can't be changed: to change the wording, start a new version from this one.{/ts}
      <a class="button" href="{$copyUrl}">{ts}New version from this one{/ts}</a>
    </div>
  {else}
    <div class="help">
      {ts}Start each clause with a line "## Title"; everything up to the next "##" line is its text. Signers initial every clause.{/ts}
      {ts}Saving without a start date keeps a draft you can change. Setting a start date publishes the version: from then on it can never be changed or deleted, and it takes over on that day.{/ts}
    </div>
  {/if}
  <table class="form-layout-compressed">
    {foreach from=$fields item=name}
      <tr><td class="label">{$form.$name.label}</td><td>{$form.$name.html}</td></tr>
    {/foreach}
  </table>
  {if $published}
    <p class="crm-waivers-muted">{ts}Text hash (SHA-256):{/ts} <code>{$version.text_hash|escape}</code><br>
      {ts}With guardian clauses:{/ts} <code>{$version.guardian_text_hash|escape}</code></p>
  {/if}
  <p><a href="{$versionsUrl}">{ts}All versions of this waiver{/ts}</a></p>
  <div class="crm-submit-buttons">{include file="CRM/common/formButtons.tpl" location="bottom"}</div>
</div>
{/crmScope}
