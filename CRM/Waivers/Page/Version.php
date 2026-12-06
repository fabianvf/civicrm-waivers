<?php
declare(strict_types = 1);

use Civi\Waivers\Rules;
use CRM_Waivers_ExtensionUtil as E;

/**
 * A waiver version, read only (drafts are edited in FormBuilder,
 * ang/afformWaiverVersion):
 *
 *   civicrm/admin/waiver/version/view?id=N        read it, with its hashes
 *   civicrm/admin/waiver/version/view?from=N      start a new draft from
 *                                                 its wording, and edit that
 */
class CRM_Waivers_Page_Version extends CRM_Core_Page {

  public function run() {
    $from = CRM_Utils_Request::retrieveValue('from', 'Positive');
    if ($from) {
      $this->startDraftFrom((int) $from);
    }
    $id = (int) CRM_Utils_Request::retrieveValue('id', 'Positive', NULL, TRUE);
    $v = \Civi\Api4\WaiverVersion::get()->addSelect('*', 'waiver_id.title')->addWhere('id', '=', $id)->execute()->single();
    CRM_Utils_System::setTitle(E::ts('%1: version %2', [1 => $v['waiver_id.title'], 2 => $v['version']]));
    $this->assign('version', $v);
    $this->assign('clauses', Rules::clauses($v, FALSE));
    $this->assign('guardianClauses', array_slice(Rules::clauses($v, TRUE), count($v['clauses'] ?? []), NULL, TRUE));
    $this->assign('editUrl', $v['starts'] ? NULL : CRM_Utils_System::url('civicrm/admin/waiver/version', NULL, FALSE, '?WaiverVersion1=' . $id));
    $this->assign('copyUrl', CRM_Utils_System::url('civicrm/admin/waiver/version/view', ['from' => $id]));
    $this->assign('versionsUrl', CRM_Utils_System::url('civicrm/admin/waiver/versions', NULL, FALSE, '?waiver_id=' . $v['waiver_id']));
    Civi::resources()->addStyleFile(E::LONG_NAME, 'css/waivers.css');
    parent::run();
  }

  /**
   * A new draft with the same wording, labelled "<version> draft" (with a
   * number if that's taken), then on to editing it.
   */
  private function startDraftFrom(int $from): void {
    $v = \Civi\Api4\WaiverVersion::get()->addWhere('id', '=', $from)->execute()->single();
    $taken = \Civi\Api4\WaiverVersion::get(FALSE)->addSelect('version')->addWhere('waiver_id', '=', $v['waiver_id'])->execute()->column('version');
    $label = E::ts('%1 draft', [1 => $v['version']]);
    for ($n = 2; in_array($label, $taken, TRUE); $n++) {
      $label = E::ts('%1 draft %2', [1 => $v['version'], 2 => $n]);
    }
    $draft = \Civi\Api4\WaiverVersion::create()->setValues([
      'waiver_id' => $v['waiver_id'],
      'version' => $label,
    ] + array_intersect_key($v, array_flip(['title', 'intro', 'clauses', 'guardian_clauses', 'agreement'])))->execute()->single();
    CRM_Utils_System::redirect(CRM_Utils_System::url('civicrm/admin/waiver/version', NULL, FALSE, '?WaiverVersion1=' . $draft['id']));
  }

}
