<?php

declare(strict_types=1);

namespace Drupal\user_registration_code\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Render\BubbleableMetadata;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\user\UserInterface;

/**
 * Provides the [user:registration-code] token.
 */
class UserRegistrationCodeTokenHooks {

  use StringTranslationTrait;

  /**
   * Implements hook_token_info().
   */
  #[Hook('token_info')]
  public function tokenInfo(): array {
    return [
      'tokens' => [
        'user' => [
          'registration-code' => [
            'name' => $this->t('Registration code'),
            'description' => $this->t('The registration code the person entered.'),
          ],
        ],
      ],
    ];
  }

  /**
   * Implements hook_tokens().
   */
  #[Hook('tokens')]
  public function tokens(string $type, array $tokens, array $data, array $options, BubbleableMetadata $bubbleable_metadata): array {
    if ($type !== 'user' || !isset($tokens['registration-code']) || !(($data['user'] ?? NULL) instanceof UserInterface)) {
      return [];
    }

    /** @var \Drupal\user\UserInterface $account */
    $account = $data['user'];
    if (!$account->hasField(UserRegistrationCodeHooks::FIELD)) {
      return [];
    }

    $bubbleable_metadata->addCacheableDependency($account);
    $code = trim((string) $account->get(UserRegistrationCodeHooks::FIELD)->value);
    // Leave the token unreplaced when empty so the caller's "clear" option
    // applies.
    return $code === '' ? [] : [$tokens['registration-code'] => $code];
  }

}
