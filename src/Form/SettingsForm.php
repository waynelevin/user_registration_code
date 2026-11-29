<?php

declare(strict_types=1);

namespace Drupal\user_registration_code\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\user_registration_code\Hook\UserRegistrationCodeHooks;

/**
 * Settings form for the user Registration code field.
 */
final class SettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'user_registration_code_settings';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return [UserRegistrationCodeHooks::CONFIG];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $target = UserRegistrationCodeHooks::CONFIG . ':';
    $config = $this->config(UserRegistrationCodeHooks::CONFIG);
    $when_enabled = [':input[name="enabled"]' => ['checked' => TRUE]];

    $form['enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Show the Registration code field'),
      '#description' => $this->t('Turning it off hides the field from every form, so anyone can register, but keeps any codes already saved.'),
      '#default_value' => $config->get('enabled') ?? TRUE,
      '#config_target' => $target . 'enabled',
    ];

    $form['registration_code'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Registration code'),
      '#description' => $this->t('The code people must enter to register. Case sensitive; spaces at either end are ignored. Changing it doesn\'t affect existing accounts.'),
      '#maxlength' => 64,
      '#default_value' => $config->get('registration_code') ?? '',
      '#config_target' => $target . 'registration_code',
      '#states' => ['required' => $when_enabled],
    ];

    $form['forms'] = [
      '#type' => 'details',
      '#title' => $this->t('Which forms show the field'),
      '#open' => TRUE,
      '#states' => ['visible' => $when_enabled],
    ];
    $form['forms']['form_register'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Registration form (/user/register)'),
      '#description' => $this->t('The public sign-up form for new visitors.'),
      '#default_value' => (bool) ($config->get('form_register') ?? TRUE),
      '#config_target' => $target . 'form_register',
    ];
    $form['forms']['form_admin_create'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Admin Add user form (/admin/people/create)'),
      '#description' => $this->t('The form administrators use to create accounts for other people.'),
      '#default_value' => (bool) ($config->get('form_admin_create') ?? FALSE),
      '#config_target' => $target . 'form_admin_create',
    ];
    $form['forms']['form_edit'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Account edit form'),
      '#description' => $this->t('The Edit tab on a user account (/user/ID/edit), used by the account owner and administrators.'),
      '#default_value' => (bool) ($config->get('form_edit') ?? FALSE),
      '#config_target' => $target . 'form_edit',
    ];

    $form['required'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Mandatory'),
      '#description' => $this->t('Users must enter the registration code on the forms that show the field.'),
      '#default_value' => $config->get('required') ?? TRUE,
      '#config_target' => $target . 'required',
      '#states' => ['disabled' => [':input[name="enabled"]' => ['checked' => FALSE]]],
    ];

    $form['label'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Label'),
      '#required' => TRUE,
      '#maxlength' => 255,
      '#default_value' => $config->get('label') ?? 'Registration code',
      '#config_target' => $target . 'label',
    ];

    $form['placeholder'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Placeholder text'),
      '#description' => $this->t('Shown inside the empty field. Leave empty for none.'),
      '#maxlength' => 255,
      '#default_value' => $config->get('placeholder') ?? 'Case sensitive',
      '#config_target' => $target . 'placeholder',
    ];

    $form['help_text'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Help text'),
      '#description' => $this->t('Shown under the field. Leave empty for none.'),
      '#maxlength' => 512,
      '#default_value' => $config->get('help_text') ?? '',
      '#config_target' => $target . 'help_text',
    ];

    $form['error_message'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Error message'),
      '#description' => $this->t('Shown when the code entered is not correct.'),
      '#required' => TRUE,
      '#maxlength' => 255,
      '#default_value' => $config->get('error_message') ?? '',
      '#config_target' => $target . 'error_message',
    ];

    $form['weight'] = [
      '#type' => 'number',
      '#title' => $this->t('Weight (order)'),
      '#description' => $this->t('Position of the field on the form. Lower numbers appear higher. Compare with the weights under Account settings > Manage form display.'),
      '#step' => 1,
      '#min' => -100,
      '#max' => 100,
      '#required' => TRUE,
      '#default_value' => $config->get('weight') ?? 11,
      '#config_target' => $target . 'weight',
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state): void {
    if ($form_state->getValue('enabled') && trim((string) $form_state->getValue('registration_code')) === '') {
      $form_state->setErrorByName('registration_code', $this->t('Enter the registration code people must use, or switch the field off.'));
    }
    parent::validateForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $form_state->setValue('registration_code', trim((string) $form_state->getValue('registration_code')));
    parent::submitForm($form, $form_state);

    // The label, placeholder, help text and weight are part of the field
    // definition. Store the new definition too, so the status report doesn't
    // say the field needs to be updated. (The column itself is unchanged.)
    $field_manager = \Drupal::service('entity_field.manager');
    $field_manager->clearCachedFieldDefinitions();
    $update_manager = \Drupal::entityDefinitionUpdateManager();
    $definition = $field_manager->getFieldStorageDefinitions('user')[UserRegistrationCodeHooks::FIELD] ?? NULL;
    if ($definition && $update_manager->getFieldStorageDefinition(UserRegistrationCodeHooks::FIELD, 'user')) {
      $update_manager->updateFieldStorageDefinition($definition);
    }
  }

}
