# ImageGen Web App

ImageGen is a web app for creating images from text prompts and keeping track
of generation activity and credit usage. It's based on PixelForge's image-generation API.

## Features

### Sign in and account creation

Create an account or sign in to access the image-generation workspace.

- **Pages:** `/register`, `/login`

### Image generation

Create an image by describing it in a prompt. Choose square, landscape, or
portrait dimensions and a quality level, and optionally add reference image
URLs. Before generation starts, review the estimated cost and available credits.
Generation progress and the resulting image are shown in the workspace, with
recent generations available in the history sidebar.

- **Page:** `/chats`

### Generation history and usage

Review past generations with their status, prompt, image, dimensions, quality,
estimated and actual costs, and available token-usage details. Open a generation
for more information, copy its prompt, refresh the list, or browse between pages
of history.

- **Page:** `/usage`

### Credits

View the current credit balance and select an amount of demo credits to add.
Generation estimates show the credits required before you confirm. Failed
generations return reserved credits. Credit purchases in this demo do not
collect payment.

- **Page:** `/credits`

### Profile

Update your name and email address, resend an email verification message when
needed, or delete your account.

- **Page:** `/settings/profile`

### Security

Change your password, set up two-factor authentication and recovery codes, and
register or manage passkeys for passwordless sign-in.

- **Page:** `/settings/security`

### Appearance

Choose light, dark, or system-matched appearance.

- **Page:** `/settings/appearance`

## Screenshots

Add screenshots to `screenshots/` using the filenames below. The images will
appear here once those files are added.

### Sign in and account creation

![Sign in and registration pages](screenshots/account-access.png)

### Image generation

![Image generation workspace](screenshots/image-generation.png)

### Generation history and usage

![Generation history and usage page](screenshots/generation-history.png)

### Credits

![Credits page](screenshots/credits.png)
