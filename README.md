# User Registration Code

Adds a **Registration code** field to Drupal user accounts. People must enter
the code set on the settings page to register, so only people you've given
the code to can create an account. The code each person entered is saved on
their account.

Based on User Registration Mobile, with
the same settings except Saved format and the unique-number settings.

- **Machine name:** `user_registration_code`
- **Field:** `registration_code` on the `user` entity (`varchar(64)`)
- **Requires:** Drupal `^11.1 || ^12`, core User module

## Installing

With Composer, add the repository to your project's `composer.json`, then
require the module:

```bash
composer config repositories.user_registration_code vcs https://github.com/waynelevin/user_registration_code
composer require waynelevin/user_registration_code
drush en user_registration_code
```

Composer puts it in your custom modules folder (`web/modules/custom/`, the
`drupal-custom-module` type). Or copy the folder there by hand and enable it.

## Settings

**Configuration → People → User registration code**
(`/admin/config/people/user-registration-code`), permission
*Administer user registration code settings*:

| Setting | Default | What it does |
|---|---|---|
| Show the Registration code field | on | Master switch. Off hides the field everywhere (anyone can register); saved codes are kept. |
| Registration code | *(empty)* | The code people must enter. Required while the field is on. |
| Which forms show the field | Registration form only | Registration form (`/user/register`), admin Add user form (`/admin/people/create`), account edit form. |
| Mandatory | on | The field must be filled in on the forms that show it. |
| Label | Registration code | |
| Placeholder text | Case sensitive | Shown inside the empty field. |
| Help text | Enter the registration code you were given. | Shown under the field. |
| Error message | The registration code is not correct. | |
| Weight (order) | 11 | Position on the form (Mobile is 10). |

## How the check works

- The entered code must match the **Registration code** setting exactly. It
  is **case sensitive**; only spaces at either end are ignored.
- **Changing the code** doesn't affect existing accounts. If the field is
  shown on the account edit form, a code saved earlier that hasn't been
  changed is accepted, so nobody is locked out of editing their account.
- When the field is off, or hidden on a form, nothing is checked there.

## Seeing the codes

- The field is private: only the account's owner, and people with
  *View any user's registration code*, can see it.
- Show it on profile pages under **Account settings → Manage display**, or add
  it to Views as a User field.
- Token: `[user:registration-code]`.

## Uninstalling

Uninstalling removes the field, its data and the settings.
