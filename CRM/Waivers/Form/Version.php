<?php
declare(strict_types = 1);

use Civi\Waivers\ClauseText;
use CRM_Waivers_ExtensionUtil as E;

/**
 * civicrm/admin/waiver/version: write a waiver's wording.
 *
 *   ?waiver_id=N        a new draft
 *   ?id=N               edit a draft, or read a published version
 *   ?waiver_id=N&from=M a new draft starting from version M's wording
 *
 * Clauses are typed as "## Title" blocks (ClauseText). Giving a start date
 * publishes the version, after which this form only shows it.
 */
class CRM_Waivers_Form_Version extends CRM_Core_Form {

  private ?array $version = NULL;

  private array $waiver;

  public function preProcess(): void {
    $id = CRM_Utils_Request::retrieve('id', 'Positive', $this);
    if ($id) {
      $this->version = \Civi\Api4\WaiverVersion::get(FALSE)->addWhere('id', '=', $id)->execute()->single();
    }
    $waiverId = $this->version['waiver_id'] ?? CRM_Utils_Request::retrieve('waiver_id', 'Positive', $this, TRUE);
    $this->waiver = \Civi\Api4\Waiver::get(FALSE)->addWhere('id', '=', $waiverId)->execute()->single();
    $published = !empty($this->version['starts']);
    CRM_Utils_System::setTitle($published
      ? E::ts('%1: version %2', [1 => $this->waiver['title'], 2 => $this->version['version']])
      : ($this->version ? E::ts('%1: edit draft %2', [1 => $this->waiver['title'], 2 => $this->version['version']]) : E::ts('%1: new version', [1 => $this->waiver['title']])));
    $this->assign('published', $published);
    $this->assign('version', $this->version);
    $this->assign('versionsUrl', CRM_Utils_System::url('civicrm/admin/waiver/versions', NULL, FALSE, '?waiver_id=' . $this->waiver['id']));
    $this->assign('copyUrl', $this->version ? CRM_Utils_System::url('civicrm/admin/waiver/version', ['reset' => 1, 'waiver_id' => $this->waiver['id'], 'from' => $this->version['id']]) : NULL);
  }

  public function buildQuickForm(): void {
    $this->add('text', 'version', E::ts('Version'), ['class' => 'huge'], TRUE);
    $this->add('text', 'title', E::ts('Heading'), ['class' => 'huge'], TRUE);
    $this->add('textarea', 'intro', E::ts('Introduction'), ['rows' => 4, 'class' => 'huge']);
    $this->add('textarea', 'clauses', E::ts('Clauses everyone initials'), ['rows' => 18, 'class' => 'huge'], TRUE);
    $this->add('textarea', 'guardian_clauses', E::ts('Clauses for guardians signing for children'), ['rows' => 6, 'class' => 'huge']);
    $this->add('textarea', 'agreement', E::ts('Agreement'), ['rows' => 3, 'class' => 'huge'], TRUE);
    $this->add('datepicker', 'starts', E::ts('Publish, starting on'), [], FALSE, ['time' => FALSE]);
    $this->assign('fields', ['version', 'title', 'intro', 'clauses', 'guardian_clauses', 'agreement', 'starts']);
    $this->addFormRule([self::class, 'rules']);
    if (!empty($this->version['starts'])) {
      $this->freeze();
      return;
    }
    $this->addButtons([
      ['type' => 'next', 'name' => E::ts('Save'), 'isDefault' => TRUE],
      ['type' => 'cancel', 'name' => E::ts('Cancel')],
    ]);
  }

  public function setDefaultValues(): array {
    $from = $this->version;
    $copyOf = CRM_Utils_Request::retrieve('from', 'Positive', $this);
    if (!$from && $copyOf) {
      $from = \Civi\Api4\WaiverVersion::get(FALSE)->addWhere('id', '=', $copyOf)->addWhere('waiver_id', '=', $this->waiver['id'])->execute()->first();
      if ($from) {
        unset($from['version'], $from['starts']);
      }
    }
    if (!$from) {
      return ['title' => $this->waiver['title']];
    }
    return [
      'version' => $from['version'] ?? '',
      'title' => $from['title'],
      'intro' => $from['intro'],
      'clauses' => ClauseText::format($from['clauses'] ?? []),
      'guardian_clauses' => ClauseText::format($from['guardian_clauses'] ?? []),
      'agreement' => $from['agreement'],
      'starts' => $from['starts'] ?? NULL,
    ];
  }

  public static function rules(array $values): array|bool {
    $errors = [];
    foreach (['clauses', 'guardian_clauses'] as $field) {
      try {
        $parsed = ClauseText::parse((string) ($values[$field] ?? ''));
        if ($field === 'clauses' && !$parsed) {
          $errors[$field] = E::ts('Write at least one clause, starting with a line "## Title".');
        }
      }
      catch (\InvalidArgumentException $e) {
        $errors[$field] = $e->getMessage();
      }
    }
    return $errors ?: TRUE;
  }

  public function postProcess(): void {
    $values = $this->exportValues();
    $record = [
      'waiver_id' => $this->waiver['id'],
      'version' => trim($values['version']),
      'title' => trim($values['title']),
      'intro' => trim((string) $values['intro']),
      'clauses' => ClauseText::parse($values['clauses']),
      'guardian_clauses' => ClauseText::parse((string) $values['guardian_clauses']),
      'agreement' => trim($values['agreement']),
      'starts' => $values['starts'] ?: NULL,
    ];
    if ($this->version) {
      $record['id'] = $this->version['id'];
    }
    \Civi\Api4\WaiverVersion::save()->addRecord($record)->execute();
    CRM_Core_Session::setStatus($record['starts']
      ? E::ts('Version %1 is published. It can no longer be changed.', [1 => $record['version']])
      : E::ts('Draft %1 saved.', [1 => $record['version']]), '', 'success');
    CRM_Core_Session::singleton()->pushUserContext(CRM_Utils_System::url('civicrm/admin/waiver/versions', NULL, FALSE, '?waiver_id=' . $this->waiver['id']));
  }

}
