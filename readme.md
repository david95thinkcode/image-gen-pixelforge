# ImageGen

ImageGen is a web app for creating images from text prompts and keeping track
of generation activity and credit usage. It's based on PixelForge's image-generation API.

![Main Page](./public/screenshots/main-page.png)

## 1. DEMO

* Here's a quick screen recording of how it works ➡️  :
    * part 1: [screen-recording-video](https://www.dropbox.com/scl/fi/zvi6u37otogp9lk2dlwye/step-1-generation-samples-2026-12-01-14-19-18.mp4?rlkey=3bnlhj3t2ddo0yu5hrh40siit&st=fpicepz4&dl=0).
    * part 2: [screen-recording-video](https://www.dropbox.com/scl/fi/gml6lpr5eub418gus3fgu/step-2-generation-history.mp4?rlkey=m69z6defyfud3uf649gv8j79y&st=ow4ub2wo&dl=0).

If you don't mind watching a longer demo, check this [demo video](https://www.dropbox.com/scl/fi/gml6lpr5eub418gus3fgu/step-2-generation-history.mp4?rlkey=m69z6defyfud3uf649gv8j79y&st=ow4ub2wo&dl=0).

## 2. Features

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

![Usage or history](./public/screenshots/generation-history.gif)

### Credits

View the current credit balance and select an amount of demo credits to add.
Generation estimates show the credits required before you confirm. Failed
generations return reserved credits. Credit purchases in this demo do not
collect payment.

- **Page:** `/credits`

![Buying credit](./public/screenshots/add-credits.gif)

## 3. Tech stack

Web app built with Laravel 13, Inertia.js, Vue 3, and Tailwind CSS. It uses PixelForge's image-generation API for creating images from text prompts.
Some environment variables are required: 

```env
PIXELFORGE_SECRET=
PIXELFORGE_API_KEY=
PIXELFORGE_API_BASE_URL=
```

## 4. Disclosure:
* This demo app is for demonstration purposes only. It does not collect payment or provide real credits. The credit system is simulated for the demo.
* This demo app does not implement a whole set of security measures for production use. At least it does includes basic security including user authentication, input validation and Webhook signature verification is implemented to ensure that the requests are coming from PixelForge's API.
It is intended for demonstration purposes only but for production use, additional security measures should be implemented.

