<?php

declare(strict_types=1);

namespace Drupal\user_registration_code\Hook;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityFormInterface;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Field\BaseFieldDefinition;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Provides and checks the Registration code field on user accounts.
 */
class UserRegistrationCodeHooks {

  /**
   * Machine name of the field this module creates.
   */
  public const FIELD = 'registration_code';

  /**
   * The module's config object.
   */
  public const CONFIG = 'user_registration_code.settings';

  public function __construct(
    protected ConfigFactoryInterface $configFactory,
    protected RouteMatchInterface $routeMatch,
  ) {}

  /**
   * Implements hook_entity_base_field_info().
   */
  #[Hook('entity_base_field_info')]
  public function entityBaseFieldInfo(EntityTypeInterface $entity_type): array {
    if ($entity_type->id() !== 'user') {
      return [];
    }

    $config = $this->configFactory->get(self::CONFIG);
    $enabled = (bool) ($config->get('enabled') ?? TRUE);

    // "Mandatory" is applied per form in alterForm(), so the field can be
    // hidden on some forms without blocking them.
    $field = BaseFieldDefinition::create('string')
      ->setLabel((string) ($config->get('label') ?: 'Registration code'))
      ->setDescription(trim((string) ($config->get('help_text') ?? '')))
      ->setSetting('max_length', 64)
      // Fixed widget. Whether it shows on the profile page is set under
      // Account settings > Manage display.
      ->setDisplayConfigurable('form', FALSE)
      ->setDisplayConfigurable('view', TRUE);

    if ($enabled) {
      $field->setDisplayOptions('form', [
        'type' => 'string_textfield',
        'weight' => (int) ($config->get('weight') ?? 11),
        'settings' => [
          'size' => 30,
          'placeholder' => (string) ($config->get('placeholder') ?? ''),
        ],
      ]);
    }
    else {
      $field->setDisplayOptions('form', ['region' => 'hidden']);
    }

    return [self::FIELD => $field];
  }

  /**
   * Implements hook_entity_field_access().
   *
   * The code a person entered is private: only its owner, and people with
   * the "View any user's registration code" permission, can see it.
   * Editing isn't affected.
   */
  #[Hook('entity_field_access')]
  public function entityFieldAccess(string $operation, FieldDefinitionInterface $field_definition, AccountInterface $account, ?FieldItemListInterface $items = NULL): AccessResultInterface {
    if ($operation !== 'view' || $field_definition->getTargetEntityTypeId() !== 'user' || $field_definition->getName() !== self::FIELD) {
      return AccessResult::neutral();
    }
    if ($account->hasPermission('view any user registration code')) {
      return AccessResult::neutral()->cachePerPermissions();
    }
    $owner = $items?->getEntity();
    $is_owner = $owner && !$owner->isNew() && (int) $owner->id() === (int) $account->id() && $account->isAuthenticated();
    return AccessResult::forbiddenIf(!$is_owner)->cachePerPermissions()->cachePerUser();
  }

  /**
   * Implements hook_form_FORM_ID_alter() for user_register_form.
   */
  #[Hook('form_user_register_form_alter')]
  public function formUserRegisterFormAlter(array &$form, FormStateInterface $form_state, string $form_id): void {
    $setting = $this->routeMatch->getRouteName() === 'user.admin_create' ? 'form_admin_create' : 'form_register';
    $this->alterForm($form, $setting);
  }

  /**
   * Implements hook_form_FORM_ID_alter() for user_form (account edit).
   */
  #[Hook('form_user_form_alter')]
  public function formUserFormAlter(array &$form, FormStateInterface $form_state, string $form_id): void {
    // "user_form" is also the base form of the registration and admin Add
    // user forms, which formUserRegisterFormAlter() handles.
    if ($form_id !== 'user_form') {
      return;
    }
    $this->alterForm($form, 'form_edit');
  }

  /**
   * Shows or hides the field, sets "required" and adds the code check.
   */
  protected function alterForm(array &$form, string $setting): void {
    $config = $this->configFactory->get(self::CONFIG);

    // Rebuild cached forms (e.g. the anonymous registration page) on save.
    $cache = CacheableMetadata::createFromRenderArray($form);
    $cache->addCacheableDependency($config);
    $cache->addCacheTags(['entity_field_info']);
    $cache->addCacheContexts(['route.name']);
    $cache->applyTo($form);

    if (!isset($form[self::FIELD])) {
      return;
    }

    // Hidden on this form: the saved code is kept unchanged.
    if (!($config->get($setting) ?? FALSE)) {
      $form[self::FIELD]['#access'] = FALSE;
      return;
    }

    if ($config->get('required') && isset($form[self::FIELD]['widget'][0]['value'])) {
      $form[self::FIELD]['widget'][0]['value']['#required'] = TRUE;
    }
    $form['#validate'][] = [self::class, 'validateCode'];
  }

  /**
   * Checks the entered code matches the Registration code setting.
   *
   * Ignores spaces at either end and upper/lower case. A code that was saved
   * earlier and hasn't been changed (e.g. on the account edit form after the
   * setting has changed) is accepted, so people aren't locked out of editing
   * their account.
   */
  public static function validateCode(array &$form, FormStateInterface $form_state): void {
    $config = \Drupal::config(self::CONFIG);
    $value = $form_state->getValue(self::FIELD);
    $entered = trim((string) (is_array($value) ? ($value[0]['value'] ?? '') : $value));

    // Empty values are handled by the "Mandatory" setting.
    if ($entered === '') {
      return;
    }

    $form_object = $form_state->getFormObject();
    $account = $form_object instanceof EntityFormInterface ? $form_object->getEntity() : NULL;
    if ($account && !$account->isNew()) {
      $original = \Drupal::entityTypeManager()->getStorage('user')->loadUnchanged($account->id());
      if ($original && trim((string) $original->get(self::FIELD)->value) === $entered) {
        return;
      }
    }

    $code = trim((string) ($config->get('registration_code') ?? ''));
    if ($code === '' || mb_strtolower($entered) !== mb_strtolower($code)) {
      $message = (string) ($config->get('error_message')
        ?: new TranslatableMarkup('The registration code is not correct.'));
      $form_state->setErrorByName(self::FIELD, $message);
      return;
    }

    $form_state->setValue([self::FIELD, 0, 'value'], $entered);
  }

}
