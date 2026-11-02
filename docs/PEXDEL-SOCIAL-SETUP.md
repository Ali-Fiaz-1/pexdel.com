# PEXDEL: Instagram and Facebook setup

## What you need to do

- Use a **Business or Creator Instagram account** for PEXDEL.
- Have access to PEXDEL's **Facebook Page** and permission to manage it.
- Create a Meta developer app and add **Instagram API with Instagram Login**.
- For Instagram, prepare the **Instagram user ID** and a **long-lived Instagram access token** with `instagram_business_basic` permission. The website only reads posts; it does not need permission to publish them. [Meta's Instagram Login collection](https://www.postman.com/meta/instagram/folder/1z5vxzu/instagram-api-with-instagram-login)
- For Facebook, prepare the **Facebook Page ID** and a **Page access token** with `pages_read_engagement`. Page discovery uses `pages_show_list`. [Meta's Page-token example](https://www.postman.com/meta/instagram/documentation/6yqw8pt/instagram-api?entity=request-23987686-ab559ffb-8e2c-4b0a-b43a-5737b6d2f672)
- Copy the API version shown in your Meta app settings into the website's social settings.
- Enter IDs and tokens in the **private admin social settings**. Do not put tokens in page content, public JavaScript, screenshots, or chat.
- Save the connection, run the first sync, and check the imported posts on **Life at Pexdel**.
- Add a hosting **scheduled task/cron job** to run the social sync every 15 minutes. Your host or developer can set this once.
- Reconnect an account if Meta revokes access or a token expires. The admin should show the last successful sync and any reconnect message.
- Until connected, the site uses clearly marked sample social posts. These are not live Instagram or Facebook posts.

## Also send when ready

- Official PEXDEL website domain, email address, phone/WhatsApp number, and social profile links.
- Real team names, roles, short bios, and photos.
- Real event photos with captions and dates.
- Actual job titles, requirements, location/work arrangement, application deadline, and recruitment contact.
- Where applicants' CVs and contact enquiries should be delivered, and the company privacy/retention requirements.

## Developer connection notes

- Keep Instagram Login and Facebook Login adapters separate. Instagram Login uses an Instagram token and `graph.instagram.com`; Facebook Login uses Facebook permissions and `graph.facebook.com`. A Page linked to the Instagram professional account is required for the **Facebook Login** route. [Meta's Facebook Login notes](https://www.postman.com/meta/instagram/documentation/6yqw8pt/instagram-api?entity=request-23987686-894be833-d0b6-4877-859e-c61ae6474d64)
- For the preferred Instagram Login route, read `GET https://graph.instagram.com/{version}/{instagram-user-id}/media`. Request `id,caption,media_type,media_url,thumbnail_url,permalink,timestamp`. For carousels, request children separately or expand `children{id,media_type,media_url,thumbnail_url}`. Render video thumbnails as feed cards linked to the original post. Some optional fields are absent for particular media types; handle this without failing the feed. [Instagram media reference](https://developers.facebook.com/docs/instagram-platform/reference/instagram-media)
- Read Facebook Page-owned posts with `GET https://graph.facebook.com/{version}/{page-id}/posts`. Start with `id,message,created_time,permalink_url,full_picture`; optionally request `attachments{media,type,url,subattachments}` for multi-image posts. `posts` represents Page-owned posts; do not substitute a visitor/community feed. Confirm the fields against the selected Graph version during the first account test. [Pages posts guide](https://developers.facebook.com/docs/pages-api/posts/)
- To obtain a Page token through Facebook Login, use the authorized user's `GET /{version}/me/accounts?fields=id,name,access_token,tasks,instagram_business_account`. Store the selected Page ID and its Page access token. The nested `instagram_business_account.id` belongs to the Facebook Login integration; do not assume it can be used with an Instagram Login token. [Meta's token example](https://www.postman.com/meta/instagram/documentation/6yqw8pt/instagram-api?entity=request-23987686-3fe78620-2258-44b6-893f-42d76c7200d7)
- Make the Graph API version configurable and pin it in every media/posts URL. Use a version currently supported by the connected app; never silently fall back to an unversioned API. [Meta version changelog](https://developers.facebook.com/docs/graph-api/changelog)
- For Instagram Login long-lived tokens, Meta provides `GET https://graph.instagram.com/refresh_access_token?grant_type=ig_refresh_token&access_token={token}`. Track the returned `expires_in`, renew before expiry, and replace the encrypted stored token after a successful refresh. The commonly documented conditions are that the token is unexpired and at least 24 hours old; confirm the current policy when connecting. Facebook Page tokens do not use this Instagram refresh endpoint. [Instagram business login/token guide](https://developers.facebook.com/docs/instagram-platform/instagram-api-with-instagram-login/business-login)
- Run synchronization on the server, store tokens encrypted outside the web root, and never return tokens in public responses. Use cron with a CLI entry point; a public URL that anyone can trigger is not a substitute.
- Upsert imported items by platform and post ID; preserve manually uploaded content. Respect pagination, timeouts and API errors. Keep the last successful cache when a provider is unavailable. Refetch media URLs on each successful sync rather than treating them as permanent assets.
- Fifteen-minute polling means **periodic updates**, not instant updates. Do not claim an immediate Instagram new-post webhook unless the app has a supported, configured subscription for that event.
- App review, account roles, and business verification depend on how the Meta app is used. Follow the dashboard's requirements for the connected accounts rather than requesting publishing, messaging, or comment permissions for this read-only feed.

## Verification status

- Checked on **29 October 2026** using Meta's official Postman workspace and its Instagram collections. [Meta's official team page](https://www.postman.com/meta)
- Direct `developers.facebook.com` reference pages returned HTTP 429 or could not be fetched during this check. The reference endpoint/field and token-refresh notes above must be confirmed with the chosen app version at connection time; they are not a claim that a live account sync has already been tested.
- No PEXDEL access tokens were supplied or used. Live import and token renewal can be verified only after the accounts are connected.
