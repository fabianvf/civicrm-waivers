<?php
declare(strict_types = 1);

use CRM_Waivers_ExtensionUtil as E;

/**
 * civicrm/waiver?name=<waiver>: the waiver in force and the form to sign
 * it. js/sign.js posts to Waiver.sign through CiviCRM's API, which checks
 * everything again; this page only shows the text and the fields the
 * waiver asks for.
 */
class CRM_Waivers_Page_Sign extends CRM_Core_Page {

  public function run() {
    $name = (string) CRM_Utils_Request::retrieveValue('name', 'String');
    $text = $name === '' ? NULL : \Civi\Api4\Waiver::text(FALSE)->setName($name)->execute()->first();
    if (!$text) {
      CRM_Utils_System::sendResponse(new \GuzzleHttp\Psr7\Response(404, [], E::ts('There is no waiver to sign here.')));
    }
    CRM_Utils_System::setTitle($text['title']);
    $this->assign('waiver', $text);
    Civi::resources()
      ->addStyleFile(E::LONG_NAME, 'css/waivers.css')
      ->addScriptFile(E::LONG_NAME, 'js/sign.js')
      ->addVars('waivers', [
        'name' => $text['name'],
        'hash' => $text['hash'],
        'guardianHash' => $text['guardian_hash'],
        'maxChildren' => $text['max_children'],
      ]);
    parent::run();
  }

}
