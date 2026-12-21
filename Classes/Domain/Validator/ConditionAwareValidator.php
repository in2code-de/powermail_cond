<?php

declare(strict_types=1);

namespace In2code\PowermailCond\Domain\Validator;

use In2code\Powermail\Domain\Model\Field;
use In2code\Powermail\Domain\Model\Mail;
use In2code\Powermail\Domain\Model\Page;
use In2code\Powermail\Domain\Validator\InputValidator;
use In2code\Powermail\Utility\ConfigurationUtility;
use In2code\PowermailCond\Domain\Model\Condition;
use Throwable;
use TYPO3\CMS\Extbase\Mvc\ExtbaseRequestParameters;

class ConditionAwareValidator extends InputValidator
{
    private const ACTION_OPTIN_CONFIRM = 'optinConfirm';

    // Mandatory fields were validated on submit, the session with the hidden fields may be gone by now
    protected bool $isOptinConfirmation = false;

    public function __construct(array $options = [])
    {
        parent::__construct($options);
    }

    /**
     * @param Mail $mail
     * @throws Throwable
     */
    protected function isValid($mail): void
    {
        $this->isOptinConfirmation = $this->isForwardedFromOptinConfirmation();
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
        if ($this->isOptinConfirmation) {
            return;
        }

        $arguments = $GLOBALS['TYPO3_REQUEST']->getAttribute('frontend.user')->getSessionData('tx_powermail_cond');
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

    protected function isForwardedFromOptinConfirmation(): bool
    {
        $extbaseRequestParameters = $this->getRequest()?->getAttribute('extbase');
        $originalRequest = $extbaseRequestParameters instanceof ExtbaseRequestParameters
            ? $extbaseRequestParameters->getOriginalRequest()
            : null;

        return $originalRequest?->getControllerActionName() === self::ACTION_OPTIN_CONFIRM;
    }
}
