<p align="center">
    <a href="https://github.com/StarCitizenWiki/mediawiki-extensions-EmbedVideo/releases/latest" alt="Latest Release">
        <img src="https://img.shields.io/github/v/release/starcitizenwiki/mediawiki-extensions-EmbedVideo" />
    </a>
    <a href="https://packagist.org/packages/starcitizenwiki/embedvideo" alt="Packagist">
        <img src="https://img.shields.io/badge/packagist-starcitizenwiki%2Fembedvideo-green" />
    </a>
    <a href="https://github.com/StarCitizenWiki/mediawiki-extensions-EmbedVideo/issues/new?assignees=&labels=enhancement&template=embed-service-request.md&title=Embed+Service+Request%3A+Service+Name" alt="Request new service">
        <img src="https://img.shields.io/badge/request-new%20service-informational" />
    </a>
</p>

# Extension Embed Video

![](docs/example-cover.png)![](docs/example-consent.png)

The EmbedVideo Extension is a MediaWiki extension which adds a parser function called `#ev` and various parser tags like `<youtube>` for embedding video clips from various video sharing services.
It also adds video and audio media handlers to support transforming standard `[[File:Example.mp4]]` file links into embedded HTML5 `<video>` and `<audio>` tags.

This privacy enhanced fork adds a toggleable setting that only loads external content _after_ the user gave explicit consent by clicking the video.
When a provider offers supported thumbnail metadata, the browser can fetch it before the player loads.
Set `$wgEmbedVideoFetchExternalThumbnails` to `false` to disable automatic thumbnail requests for normal embeds.
If a provider does not return a thumbnail, you can use a local image with `poster=File:Example.jpg`.
Internet Archive embeds use the item cover, including when an embed targets a file inside that item.
Deezer thumbnails are available for albums, artists, playlists, shows, and episodes.


Issues, bug reports, and feature requests may be created at the issue tracker:

https://github.com/StarCitizenWiki/mediawiki-extensions-EmbedVideo/issues

The original MediaWiki extension page is located at:

https://www.mediawiki.org/wiki/Extension:EmbedVideo

## History

Large parts of the codebase are taken from [Extension:EmbedVideo v2.9.0](https://gitlab.com/hydrawiki/extensions/EmbedVideo/-/releases/v2.9.0).

# License

EmbedVideo is released under the MIT license

http://www.opensource.org/licenses/mit-license.php

See LICENSE for more details

# Installation

## Download

There are three places to download the EmbedVideo extension. The first is directly from its GitHub project page, where active development takes place.  If you have git, you can use this incantation to check out a read-only copy of the extension source:

```
git clone https://github.com/StarCitizenWiki/mediawiki-extensions-EmbedVideo.git
```

Downloadable archive packages for numbered releases will also be available from the github project page.

## Installation Instructions

1. Download the contents of the extension, as outlined above.
2. Create an EmbedVideo folder in the extensions/ folder of your MediaWiki installation.
3. Copy the contents of this distribution into that folder
4. Install FFmpeg, when using the local video handler (enabled by default)

Add the following line to your LocalSettings.php:

```php
wfLoadExtension("EmbedVideo");
```

# Usage

## Media Handler
For locally uploaded content the process for displaying it on a page is the same as an image.  [See the image syntax documentation](https://www.mediawiki.org/wiki/Help:Images#Syntax) on MediaWiki.org for complete reference on this feature.

This example would display a video in page using a HTML5 `<video>` tag.

	[[File:Example.mp4]]

To specify the start and end timestamps in the media use the start and end parameters.  The timestamp can be formatted as one of: ss, :ss, mm:ss, hh:mm:ss, or dd:hh:mm:ss.

	[[File:Example.mp4|start=2|end=6]]

Additionally, a cover image can be set for video files by specifying a `cover=` key.

	[[File:Example.mp4|start=2|end=6|poster=File:LocalFile.png]]

### Example
![](docs/local_file_with_cover.png)
Example of a local file with a custom cover image.

### Available options
The following options are available when using the media handler for local files.
Options are added to the wikitext like `|poster=File:...` or `|start=2`.

* loop
  * Loops the audio / video
* autoplay
  * Automatically plays the file
* nocontrols
  * Disables the control elements

Options only available for video files:
* poster / cover
  * Sets a local image file as the cover of the video
* muted
  * Mutes the audio track of the video (required for autoplay)
* gif
  * Special option that sets autoplay, muted, loop and nocontrols
    e.g. makes the video behave like a gif

When `$wgEmbedVideoUseEmbedStyleForLocalVideos` is enabled two additional options are available
* title
  * Title of the video
* description
  * Description shown below the video

### Refreshing local metadata
If stored metadata for a local audio or video file needs to be rebuilt, users with the
`embedvideo-refreshmetadata` right can use the `Refresh metadata` action on the `File:` page.

This runs an explicit metadata refresh for local EmbedVideo-managed files and is intended for
admin use on installations where running maintenance scripts is not practical.

## Tags

The EmbedVideo parser function expects to be called in any of the following ways:

### \#ev - Classic Parser Tag

* `{{#ev:service|id}}`
* `{{#ev:service|id|dimensions}}`
* `{{#ev:service|id|dimensions|alignment}}`
* `{{#ev:service|id|dimensions|alignment|description}}`
* `{{#ev:service|id|dimensions|alignment|description|container}}`
* `{{#ev:service|id|dimensions|alignment|description|container|urlargs}}`

However, if needed optional arguments may be left blank by not putting anything between the pipes:

* `{{#ev:service|id|||description}}`

Alternatively each parameter can be used in any order as a named parameter. The following parameter are available:
* `id`
* `dimensions`
* `alignment`
* `description`
* `container`
* `urlArgs`
* `autoresize`
  * Set `|autoresize=true` to use the available width.
  * Unaligned iframe embeds fit beside a floating element when there is enough room. Otherwise, they move below it.
* `vAlignment`
* `width`
* `height`
* `poster` / `cover`
  * This only has an effect if `$wgEmbedVideoRequireConsent` is not set to false
* `title`
  * This only has an effect if `$wgEmbedVideoRequireConsent` is not set to false

**Do note** mixing named and unnamed parameters will require you to add all unnamed parameters (and blanks) in the previously mentioned order.
E.g. using named id and unnamed description `{{#ev:service||||This is the Description|id=abc}}`/ `{{#ev:service|id=abc|||This is the Description}}`

A full video URL can be passed as a positional argument or as the named `id` argument in `#ev` and `#evl`.
For example, `{{#ev:youtube|id=https://www.youtube.com/watch?v=pSsYTj9kCHE}}` accepts the YouTube watch URL.

When consent is required, EmbedVideo requests autoplay after the viewer loads the player.
Set a provider's autoplay parameter in `urlArgs` to override that default. For example,
`{{#ev:youtube|id=pSsYTj9kCHE|urlArgs=autoplay=0}}` disables autoplay.
SOOP uses `autoPlay` and SoundCloud uses `auto_play`. Playback depends on the provider and the viewer's browser. Some providers require another click in their player even when autoplay is requested.

### \#evu - Embed Video Url
The `{{#evu}}` parser function tries to extract the service from the host name of an url.

It takes the same arguments as `{{#ev}}`.

### \#evl - Embed Video Link
The support for `{{#evl}} / {{#vlink}}` and `<evlplayer> / <vplayer>` has been added with version 3.4.0.

The link parser function takes the following arguments:
* `id` - Video ID
* `text` - Link Text
* `player` - ID of the `<evlplayer>` if multiple exist on a page
* `service` - Name of the embed service, defaults to YouTube

Named arguments can be passed in any order, unnamed args must be passed in the order defined above.

#### \<evlplayer> / \<vplayer>
The corresponding player that plays the videos defined by `{{#evl}}` links.

Note that this implementation differs from EmbedVideo v2.x in the following areas:
* No `default content` is supported, i.e. text inside the tags
* If no `defaultid` is provided, the player displays a visible placeholder container (service=`videolink`) until a link is clicked
  * This restores legacy usage where a single player sits above a list of links
* No `style` attribute can be set
* Video lists are not supported
* This currently disregards `$wgEmbedVideoFetchExternalThumbnails` and will fetch thumbnails upon clicking a link

### Example
```mediawiki
<evlplayer w="width" h="height" class="class" id="example-player" defaultid="pSsYTj9kCHE"></evlplayer>`
{{#evl:21X5lGlDOfg|NASA Live|player=example-player}}`
{{#evl:6ZFbXIJkuI1dVNWvzJzown|text=Spotify Track|service=spotifytrack|player=example-player}}
```

Shows a YouTube embed for the video `pSsYTj9kCHE` and two video links, one for another YouTube video (NASA Live) and a Spotify track.

When `defaultid` is omitted, a placeholder player is shown until a link is clicked. You can style this placeholder via CSS, e.g.:

```css
.embedvideo.evlplayer[data-service="videolink"] .embedvideo-wrapper {
  background: #000; /* visible area before a link is clicked */
}
```

Tip: `<evlplayer>` accepts either `id` or `player` as the player name; if both are provided, `player` takes precedence.

## Gadget integration

EmbedVideo fires `embedVideo.iframeChanged` after it inserts an iframe on consent.
It also fires after `#evl` sets a new source on an existing iframe.
The hook passes the iframe, its container, and the container's current `data-service` value.
The hook does not mean that the player is ready.

```js
mw.hook( 'embedVideo.iframeChanged' ).add( ( { iframe, container, service } ) => {
	// Attach your gadget's controls to this embed.
} );
```

Use `wikipage.content` to find `.embedvideo[data-service] .embedvideo-wrapper > iframe` elements already in the page.
This covers iframes that the server renders when consent is off.
MediaWiki replays only the last hook event to a late listener.

### YouTube player API

Use `urlArgs` to enable the [YouTube IFrame Player API](https://developers.google.com/youtube/iframe_api_reference) on the embeds your gadget controls:

```mediawiki
{{#ev:youtube|id=VIDEO_ID|urlArgs=enablejsapi=1&origin=https%3A%2F%2Fwiki.example}}
```

Replace the example `origin` with the URL-encoded origin of the page.
Set the same `urlArgs` on any `#evl` links that load videos your gadget controls.
Load the API script from your gadget only when an opted-in iframe exists.

## Examples

## SharePoint
For more information on SharePoint embeds see [Issue #60](https://github.com/StarCitizenWiki/mediawiki-extensions-EmbedVideo/issues/60#issuecomment-1641493146).

### YouTube Examples

#### YouTube Example #1

For example, a video from YouTube use the 'youtube' service selector enter the raw ID:

    {{#ev:youtube|pSsYTj9kCHE}}

Or the full URL:

    {{#ev:youtube|https://www.youtube.com/watch?v=pSsYTj9kCHE}}

#### YouTube Example #2

To display the same video as a right aligned large thumbnail with a description:

    {{#ev:youtube|https://www.youtube.com/watch?v=pSsYTj9kCHE|1000|right|Example description|frame}}

#### YouTube Example #3

Creating a video list for Youtube. This allows you to queue a set of video in a temporary playlist. Use the `youtubevideolist` service selector:

    {{#ev:youtubevideolist|-D--GWwca0g|||||playlist=afpRzcAAZVM,gMEHZPZTAVc,lom_plwy9iA,BSWYMQEQhEo,EREaWhXj4_Q}}

#### YouTube Example #4
Using the service name as a parser tag

    <youtube>https://www.youtube.com/watch?v=eAORm-8b1Eg</youtube>

#### YouTube Example #5
Using a local file as an embed thumbnail

    {{#ev:youtube|pSsYTj9kCHE|poster=File:LocalFile.jpg}}

#### YouTube Example #6
Using a local file as an embed thumbnail and specifying a title

    {{#ev:youtube|pSsYTj9kCHE|poster=File:LocalFile.jpg|title=Title of the Embed}}

#### YouTube Example #7
Using named parameters

    {{#ev:youtube|id=pSsYTj9kCHE|dimensions=320x320}}

#### YouTube Example #8

For YouTube to have the video start at a specific time code utilize the urlargs(URL arguments) parameter. Take the rest of the URL arguments from the custom URL and place them into the urlargs.

Please note that not all video services support extra URL arguments or may have different keys for their URL arguments.

    https://www.youtube.com/watch?v=pSsYTj9kCHE&start=76

    {{#ev:youtube|https://www.youtube.com/watch?v=pSsYTj9kCHE|||||start=76}}

or

    {{#ev:youtube|pSsYTj9kCHE|||||start=32}}

or

    {{#ev:youtube|id=pSsYTj9kCHE|urlArgs=start=32}}

or

    {{#ev:youtube|id=pSsYTj9kCHE|urlArgs=start=32&end=42}}

## Supported Services

As of version 3.x, EmbedVideo supports embedding video content from the following services:

| Site                                                     | Service Name(s)                     | ID Example                              | URL Example(s)                                                                                       |
|----------------------------------------------------------|-------------------------------------|-----------------------------------------|------------------------------------------------------------------------------------------------------|
| [Alugha](https://alugha.com/)                            | `alugha`                            | b92c4508-faeb-11e9-bc4c-93211a9e934f    | https://alugha.com/embed/web-player?v=b92c4508-faeb-11e9-bc4c-93211a9e934f                 |
| [Amazon Music](https://music.amazon.com)                 | `amazonmusic`                       | B00A9SD43S                              | https://music.amazon.com/tracks/B00A9SD43S                  |
| [Aparat](https://www.aparat.com/)                        | `aparat`                            | rajj65c                                 | https://www.aparat.com/v/rajj65c<br/>https://www.aparat.com/video/video/embed/videohash/rajj65c/vt/frame |
| [Apple Music](https://music.apple.com)                   | `applemusicalbum` - Album           | 1758766090                              | https://music.apple.com/us/album/kids/1758766090            |
| [Apple Music](https://music.apple.com)                   | `applemusicartist` - Artist         | 925515043                               | https://music.apple.com/us/artist/the-midnight/925515043    |
| [Apple Music](https://music.apple.com)                   | `applemusicplaylist` - Playlist     | pl.f4d106fed2bd41149aaacabb233eb5eb     | https://music.apple.com/us/playlist/todays-hits/pl.f4d106fed2bd41149aaacabb233eb5eb        |
| [Apple Music](https://music.apple.com)                   | `applemusictrack` - Song            | 1758766097                              | https://music.apple.com/us/song/america-2/1758766097        |
| [American Archive of Public Broadcasting](https://americanarchive.org/) | `americanarchive` | `cpb-aacip-28-901zc7s150` | https://americanarchive.org/embed/cpb-aacip-28-901zc7s150?start=1585.76&end=1984 |
| [Archive.org Videos](https://archive.org/details/movies) | `archiveorg`                        | electricsheep-flock-244-80000-6         | https://archive.org/details/electricsheep-flock-244-80000-6<br/>https://archive.org/embed/electricsheep-flock-244-80000-6 |
| [Bandcamp](https://bandcamp.com/)                        | `bandcamp`                          | 1003592798                              | https://emptyhousesmusic.bandcamp.com/album/empty-houses (Click on share/embed, and copy the id after `album=`) |
| [Bilibili](https://www.bilibili.com/)                    | `bilibili`                          | BV1Hz4y1k7ae                            | https://player.bilibili.com/player.html?bvid=1Hz4y1k7ae&amp;page=1                         |
| [CHZZK](https://chzzk.naver.com/) | `chzzk` - Clips | NEHFo5st3l | https://chzzk.naver.com/clips/NEHFo5st3l |
| [DailyMotion](https://dailymotion.com/)                  | `dailymotion`                       | x84sh87                                 | https://www.dailymotion.com/video/x84sh87                    |
| [Deezer](http://www.deezer.com/)                         | `deezeralbum` - Album               | 15684526                                | https://www.deezer.com/en/album/15684526                    |
| [Deezer](http://www.deezer.com/)                         | `deezerartist` - Artist             | 12051760                                | https://www.deezer.com/en/artist/12051760                   |
| [Deezer](http://www.deezer.com/)                         | `deezerepisode` - Podcast episodes  | 772582731                               | https://www.deezer.com/en/episode/772582731                 |
| [Deezer](http://www.deezer.com/)                         | `deezerplaylist` - Playlists        | 1282495565                              | https://www.deezer.com/en/playlist/1282495565               |
| [Deezer](http://www.deezer.com/)                         | `deezershow` - Podcasts / Shows     | 1129782                                 | https://www.deezer.com/en/show/1129782                      |
| [Deezer](http://www.deezer.com/)                         | `deezertrack` - Song                | 144566568                               | https://www.deezer.com/en/track/144566568                   |
| [Loom](https://www.loom.com/)                            | `loom`                              | e5b8c04bca094dd8a5507925ab887002        | https://www.loom.com/share/e5b8c04bca094dd8a5507925ab887002 |
| [Naver Clip](https://m.naver.com/shorts/) | `naverclip` | 845958629AFDD6F7CC81B9F35E9BB7398AFC | https://m.naver.com/shorts/?seedMediaId=845958629AFDD6F7CC81B9F35E9BB7398AFC&serviceType=CLIP |
| [NaverTV](https://tv.naver.com/) | `navertv` - legacy | 90661908 | https://tv.naver.com/embed/90661908 |
| [Niconico](http://nicovideo.jp/)                         | `niconico`                          | sm40807360                              | https://embed.nicovideo.jp/watch/sm40807360                 |
| [Peertube](https://peertube.tv/)                         | `peertube`                          | oLTHURYb8rAe9SnRAFFaLo                  | https://peertube.tv/videos/embed/oLTHURYb8rAe9SnRAFFaLo     |
| [Podbean](https://www.podbean.com/)                      | `podbean`                           | re9b6-13cbd09-pb                        | https://www.podbean.com/player-v2/?i=re9b6-13cbd09-pb       |
| [Qobuz](https://qobuz.com)                               | `qobuzalbum` - Album embed          | a1nkwok5snthb                           | https://open.qobuz.com/album/a1nkwok5snthb                  |
| [Qobuz](https://qobuz.com)                               | `qobuztrack` - Song embed           | 359452978                               | https://open.qobuz.com/track/359452978                      |
| [Reddit](https://www.reddit.com/)                        | `reddit`                            | /r/crystalgrowing/comments/1k33pyx/erythritol          | https://www.reddit.com/r/crystalgrowing/comments/1k33pyx/erythritol/        |
| SharePoint                                               | `sharepoint`                        | Not Applicable                          | https://[SUB].sharepoint.com/sites/[PATH]/_layouts/15/embed.aspx?UniqueId=[ID]&embed=[...] |
| [SoundCloud](http://soundcloud.com/)                     | `soundcloud`                        | Not Applicable                          | https://soundcloud.com/skrillex/skrillex-rick-ross-purple-lamborghini                      |
| [Spotify](http://spotify.com/)                           | `spotifyalbum` - Art                | 3B61kSKTxlY36cYgzvf3cP                  | https://open.spotify.com/album/3B61kSKTxlY36cYgzvf3cP       |
| [Spotify](http://spotify.com/)                           | `spotifyartist` - Artist            | 0YC192cP3KPCRWx8zr8MfZ                  | https://open.spotify.com/artist/0YC192cP3KPCRWx8zr8MfZ      |
| [Spotify](http://spotify.com/)                           | `spotifyepisode` - Podcast episodes | 11mET6sr9ghOJ6mi4lmZmZ                  | https://open.spotify.com/episode/11mET6sr9ghOJ6mi4lmZmZ     |
| [Spotify](https://spotify.com/)                          | `spotifyplaylist` - Playlist        | 37i9dQZF1DXcBWIGoYBM5M                  | https://open.spotify.com/playlist/37i9dQZF1DXcBWIGoYBM5M    |
| [Spotify](http://spotify.com/)                           | `spotifyshow` - Podcasts / Shows    | 7AWhoFQ3SIkEc6Yp1aOiIM                  | https://open.spotify.com/show/7AWhoFQ3SIkEc6Yp1aOiIM        |
| [Spotify](http://spotify.com/)                           | `spotify`/`spotifytrack` - Song     | 6ZFbXIJkuI1dVNWvzJzown                  | https://open.spotify.com/track/6ZFbXIJkuI1dVNWvzJzown       |
| [Takhtesefid](https://takhtesefid.org/)                  | `takhtesefid`                       | 123456789                               | https://takhtesefid.org/watch?v=123456789<br/>https://takhtesefid.org/embed?v=123456789    |
| [Tencent Video](https://v.qq.com/)                       | `tencentvideo`                      | v0362qi3ghq                             | https://v.qq.com/x/page/v0362qi3ghq.html<br/>https://v.qq.com/txp/iframe/player.html?vid=v0362qi3ghq |
| [Tidal](http://tidal.com/)                               | `tidalalbum` - Album                | 32571279                                | https://tidal.com/album/32571279                            |
| [Tidal](http://tidal.com/)                               | `tidalmix` - Radio/mix stations     | 00030606a9be498d25333827fc6fcf          | https://tidal.com/mix/00030606a9be498d25333827fc6fcf        |
| [Tidal](http://tidal.com/)                               | `tidaltrack` - Song                 | 32571291                                | https://tidal.com/track/32571291                            |
| [Tidal](http://tidal.com/)                               | `tidalvideo` - Music videos         | 325695459                               | https://tidal.com/video/325695459                           |
| [Twitch](http://www.twitch.tv)                           | `twitch` - Live Streams             | `twitchvod` - Archived Videos on Demand | twitchplayspokemon                                          |
| [Vimeo](http://www.vimeo.com)                            | `vimeo`                             | 105035718                               | http://vimeo.com/105035718                                  |
| [VK](https://vkvideo.ru/)                                | `vk`                                | -22822305_456241864                     | http://vkvideo.ru/video-22822305_456241864                  |
| [Wistia](http://wistia.com)                              | `wistia`                            | 62svuailn2                              | https://softwareag-2.wistia.com/medias/62svuailn2           |
| [Youku](http://www.youku.com/)                           | `youku`                             | XMzc0Mzg4NTE5Mg                         | https://player.youku.com/embed/XMzc0Mzg4NTE5Mg              |
| [YouTube](http://www.youtube.com/)                       | `youtube` - Single Videos           | pSsYTj9kCHE                             | https://www.youtube.com/watch?v=pSsYTj9kCHE                 |
| [YouTube](http://www.youtube.com/)                       | `youtubeplaylist` - Playlists       | PLRqwX-V7Uu6ZiZxtDDRCi6uhfTH4FilpH      | https://www.youtube.com/playlist?list=PLRqwX-V7Uu6ZiZxtDDRCi6uhfTH4FilpH   |
| [YouTube](http://www.youtube.com/)                       | `youtubevideolist` - Video List     | pSsYTj9kCHE - urlargs=playlist=pSsYTj9kCHE,pSsYTj9kCHE | https://www.youtube.com/embed/pSsYTj9kCHE?playlist=pSsYTj9kCHE,pSsYTj9kCHE  |

Use `<naverclip>…</naverclip>` or `{{#ev:naverclip|…}}` for new Naver embeds.
Use the full Clip viewer or embed URL when you have one. It keeps the service type for videos migrated from NaverTV.
Existing `navertv` embeds can keep using their NaverTV video IDs. Naver controls which of those videos remain available.

Use `<chzzk>…</chzzk>` or `{{#ev:chzzk|…}}` with a CHZZK clip ID, share URL, or iframe URL.
CHZZK allows third-party embeds for clips. Its live and full video pages restrict embedding to Naver sites.

### New Services

New services can be requested by using the following [link](https://github.com/StarCitizenWiki/mediawiki-extensions-EmbedVideo/issues/new?assignees=&labels=enhancement&template=embed-service-request.md&title=Embed+Service+Request%3A+Service+Name) or clicking `New Issue`.

# Configuration Settings

| Variable                                 | Default Value    | Description                                                                                                                                                       |
|------------------------------------------|------------------|-------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| $wgEmbedVideoAddFileExtensions           | true             | Boolean - Enable or disable adding video/audio file extensions to the list of allowable files to be uploaded.                                                     |
| $wgEmbedVideoEnableVideoHandler          | true             | Boolean - Enable or disable the video media handlers for displaying embedded video in articles.                                                                   |
| $wgEmbedVideoEnableAudioHandler          | true             | Boolean - Enable or disable the audio media handlers for displaying embedded audio in articles.                                                                   |
| $wgEmbedVideoLazyLoadLocalVideos         | false            | Boolean - Sets 'preload="none"' on every <video> element, if the local video handler is enabled.                                                                  |
| $wgEmbedVideoUseEmbedStyleForLocalVideos | false            | Boolean - Styles local videos like they are embedded content. DO NOTE: When changing this, every page with a local video needs to be updated in the parser cache! |
| $wgEmbedVideoDefaultWidth                | 320              | Integer - Globally override the default width of video players. When not set this uses the video service's default width which is typically 640 pixels.           |
| $wgEmbedVideoMinWidth                    | null             | Integer - Minimum width of video players. Widths specified below this value will be automatically bounded to it.                                                  |
| $wgEmbedVideoMaxWidth                    | null             | Integer - Maximum width of video players. Widths specified above this value will be automatically bounded to it.                                                  |
| $wgFFprobeLocation                       | /usr/bin/ffprobe | String  - Set the location of the ffprobe binary.                                                                                                                 |
| $wgEmbedVideoUseShellbox                 | false            | Boolean - Run ffprobe as a boxed command via [Shellbox](https://www.mediawiki.org/wiki/Shellbox). See [Shellbox](#shellbox) below.                               |
| $wgEmbedVideoEnabledServices             | null             | Array   - Array of service names that are allowed, if empty all services are available.                                                                           |
| $wgEmbedVideoRequireConsent              | true             | Boolean or `"remember"` - Set to true to _only_ load the iframe if the user clicks it (consent is remembered for the browser session). Set to `"remember"` to only ask once per service, stored in the browser. Set to false to always load iframes directly. |
| $wgEmbedVideoFetchExternalThumbnails     | true             | Boolean - Fetch thumbnails from supported providers before the player loads.                         |

## Shellbox

ffprobe reads every uploaded audio and video file, so you may prefer to run it in an isolated [Shellbox](https://www.mediawiki.org/wiki/Shellbox)
instead of on the main web server. If you already have a Shellbox configured, you should just need to set 3 variables:

```php
$wgEmbedVideoUseShellbox = true;
// Either a dedicated Shellbox for EmbedVideo, or a 'default' entry shared with other extensions
$wgShellboxUrls['embedvideo'] = 'http://shellbox.internal:8080/shellbox';
// Path to ffprobe *on the Shellbox host*
$wgFFProbeLocation = '/usr/bin/ffprobe';
```

The Shellbox server needs ffprobe installed. We use the service name `embedvideo` and the route
name `embedvideo-ffprobe`, which you can use to restrict allowed commands on the Shellbox side.

With `$wgEmbedVideoUseShellbox` enabled, MediaWiki selects remote execution only if it has a Shellbox URL
for `embedvideo` or `default` and a `$wgShellboxSecretKey`. Otherwise, it runs a local boxed command if
the wiki host allows shell execution and has `ffprobe` at `$wgFFProbeLocation`.
If a remote probe fails, MediaWiki does not retry it locally.

The input file is named `input.<extension>` after the uploaded file's extension
(or just `input`), so add any other extensions you allow in `$wgFileExtensions`.

The extension will send **The Entire Audio/Video File** to the shellbox so make sure the server
accepts request bodies as large as your upload limit (e.g. PHP's `post_max_size` / `upload_max_filesize` and any reverse proxy limits).

# Credits

The original version of EmbedVideo was written by Jim R. Wilson.  Additional major upgrades made by Andrew Whitworth, Alexia E. Smith, and other contributors.

See [CREDITS](CREDITS.md) for details
