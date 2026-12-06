<?php

/**
 * Job.waiverpurge: the scheduled job "Delete old waiver signatures". Scheduled
 * jobs call APIv3, so this is a thin wrapper round Waiver.purge (APIv4,
 * Civi/Api4/Action/Waiver/Purge.php), where the rules live.
 *
 * @param array $params
 *   dry_run: count what would be deleted without deleting it.
 *
 * @return array
 */
function civicrm_api3_job_Waiverpurge($params) {
  $result = \Civi\Api4\Waiver::purge(FALSE)->setDryRun(!empty($params['dry_run']))->execute();
  return civicrm_api3_create_success((array) $result, $params, 'Job', 'Waiverpurge');
}

function _civicrm_api3_job_Waiverpurge_spec(&$spec) {
  $spec['dry_run'] = [
    'title' => 'Dry run',
    'description' => 'Count what would be deleted without deleting it',
    'type' => CRM_Utils_Type::T_BOOLEAN,
  ];
}
