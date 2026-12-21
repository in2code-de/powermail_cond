<?php

declare(strict_types=1);

namespace In2code\PowermailCond\Domain\Validator;

use In2code\Powermail\Domain\Model\Field;
use In2code\Powermail\Domain\Model\Mail;
use In2code\Powermail\Domain\Model\Page;
use In2code\Powermail\Domain\Validator\InputValidator;
use In2code\Powermail\Utility\ConfigurationUtility;
use In2code\PowermailCond\Domain\Model\Condition;
use In2code\PowermailCond\Service\ConfirmedOptinMailRegistry;
use Throwable;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\Controller\TypoScriptFrontendController;

class ConditionAwareValidator extends InputValidator
{
    protected TypoScriptFrontendController $typoscriptFrontendController;

    // Mandatory fields were validated on submit, the session with the hidden fields may be gone by now
    protected bool $isConfirmedOptinMail = false;

    public function __construct(array $options = [])
    {
        parent::__construct($options);
        $this->typoscriptFrontendController = $GLOBALS['TSFE'];
    }

    /**
     * @param Mail $mail
     * @throws Throwable
     */
    public function isValid($mail): void
    {
        // Extbase creates validators with makeInstance() and options only, no constructor injection
        $this->isConfirmedOptinMail = GeneralUtility::makeInstance(ConfirmedOptinMailRegistry::class)
            ->isConfirmedMailUid($mail->getUid());
        parent::isValid($mail);
    }

    /**
     * Validate a single field
     *
     * @param mixed $value
     * @throws Throwable
     */
    protected function isValidFieldInMandatoryValidation(Field $field, $value): void
    {
        if ($this->isConfirmedOptinMail) {
            return;
        }
        $arguments = $this->typoscriptFrontendController->fe_user->getSessionData('tx_powermail_cond');
        $parentPage = $field->getPage();
        if ($parentPage === null) {
            return;
        }
        $form = $parentPage->getForm();
        $formUid = $form->getUid();
        $pageUid = $parentPage->getUid();
        $marker = $field->getMarker();

        if (ConfigurationUtility::isReplaceIrreWithElementBrowserActive()) {
            /** @var Page $page */
            foreach ($form->getPages() as $page) {
                /** @var Field $field */
                foreach ($page->getFields() as $field) {
                    if (!empty($arguments[$formUid][$pageUid][$marker][Condition::INDEX_ACTION])) {
                        if ($arguments[$formUid][$pageUid][$marker][Condition::INDEX_ACTION] ===
                            Condition::ACTION_HIDE_STRING) {
                            return;
                        }
                    }
                }
            }
        } else {
            if (!empty($arguments[Condition::INDEX_TODO][$formUid][$pageUid][$marker][Condition::INDEX_ACTION])) {
                if ($arguments[Condition::INDEX_TODO][$formUid][$pageUid][$marker][Condition::INDEX_ACTION] ===
                    Condition::ACTION_HIDE_STRING) {
                    return;
                }
            }
        }
        parent::isValidFieldInMandatoryValidation($field, $value);
    }
}
