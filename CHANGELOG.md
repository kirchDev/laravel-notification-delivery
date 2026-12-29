# Changelog

# 0.4.2 (2026-12-29)

## Documentation

- **boost:** verify notification examples against delivery rules (#52, [2519d54](https://github.com/kirchdev/laravel-notification-delivery/commit/2519d54cd6c079305721e580a1784ae32d699308)) [#37](https://github.com/kirchdev/laravel-notification-delivery/issues/37)

# 0.4.1 (2026-12-29)

## Bug Fixes

- **migrations:** migrate UUID and ULID recipients on MySQL (#49, [c2b34ee](https://github.com/kirchdev/laravel-notification-delivery/commit/c2b34ee1c65355c5e040e5a487e33a689e840574))

# 0.4.0 (2026-12-29)

## Features

- **docs:** add the generated brand assets (#36, [828f9b1](https://github.com/kirchdev/laravel-notification-delivery/commit/828f9b1e54feda1234dd41b4b20938efea67d488))
- **deferred:** queue a held-back channel with the notification's own settings (#47, [a150a90](https://github.com/kirchdev/laravel-notification-delivery/commit/a150a904905459b139b12add6b9102cc415c175f))

## Bug Fixes

- **broadcast:** support several channels from receivesBroadcastNotificationsOn() (#46, [70894dc](https://github.com/kirchdev/laravel-notification-delivery/commit/70894dc21d5eb9ee956c4defc7dd2b2062c87156))

## Documentation

- **agents:** name the gate command first (#29, [7c91dce](https://github.com/kirchdev/laravel-notification-delivery/commit/7c91dce393f0d8e10b7e37155a9ce606d759f589))
- link the package's ports to the other Laravel stacks (#29, [4d2eb6f](https://github.com/kirchdev/laravel-notification-delivery/commit/4d2eb6f87e08d4b0e6c9a8639a76aefb34a0d703))
- name the frameworks Laravel for Go and Laravel for Rust (#33, [ce8ce2b](https://github.com/kirchdev/laravel-notification-delivery/commit/ce8ce2be5a5f42f7088d84a1513a436cacfc5ede))

## [0.3.1](https://github.com/kirchDev/laravel-notification-delivery/compare/v0.3.0...v0.3.1) (2026-11-25)


### Bug Fixes

* **channels:** let the first registered enum win a colliding value ([d348fcf](https://github.com/kirchDev/laravel-notification-delivery/commit/d348fcfea15701ab02c9c8a6748e7bc49c10b387))


### Documentation

* **agents:** cut the agent notes down to their rules ([99ea076](https://github.com/kirchDev/laravel-notification-delivery/commit/99ea076a7c21f6354cf3660e117ae9b2277216dc))
* **agents:** make AGENTS.md the only agent instruction file ([3e478c3](https://github.com/kirchDev/laravel-notification-delivery/commit/3e478c33000c0753cf6c6b48175159bc1ea50629))
* **contributing:** tighten the guide and point agents at AGENTS.md ([be9dca8](https://github.com/kirchDev/laravel-notification-delivery/commit/be9dca8cd06dd561b762bf611fc0b2e0a7a83c39))
* correct the facts the delivery and channel pages got wrong ([ccd5140](https://github.com/kirchDev/laravel-notification-delivery/commit/ccd514006a574c7339c3317f1c06f070422b732c))
* **guides:** restate the channel collision rule the registry now keeps ([212b79c](https://github.com/kirchDev/laravel-notification-delivery/commit/212b79cbde3f3c9bc39340181d26703886a05966))
* **readme:** correct the configurable column and the invitation example ([ea22057](https://github.com/kirchDev/laravel-notification-delivery/commit/ea22057f5c01bb145837901ad8143c650e6740cc))
* **readme:** drop three restated claims ([961841f](https://github.com/kirchDev/laravel-notification-delivery/commit/961841f644a1d1d8dfc252c28ea0f9873c873800))
* **readme:** point the tests badge at dev ([e66e89c](https://github.com/kirchDev/laravel-notification-delivery/commit/e66e89cc548356baeb9079a08f7b5ecac107b42b))

## [0.3.0](https://github.com/kirchDev/laravel-notification-delivery/compare/v0.2.0...v0.3.0) (2026-09-14)


### ⚠ BREAKING CHANGES

* **preferences:** UpdateNotificationPreference::execute() takes a ?ChannelPreference instead of ?bool $enabled (false becomes Off, true becomes WhenAway for a quietable channel or On for any other; null still deletes the row). ListNotificationPreferences rows drop the enabled key in favour of preference (off / on / when_away / always) and add quietable. Publish and run the new migration.
* **gates:** DeliveryResolver::decideChannel() no longer consults the SuppressionPolicy, so a policy can no longer drop or re-defer a channel it already held. When the delay expires, an unread notification is delivered, a read one is discarded, and a channel switched off in the meantime is still discarded.

### Features

* **preferences:** let a recipient bypass suppression per notification type ([2609eb5](https://github.com/kirchDev/laravel-notification-delivery/commit/2609eb5e7683a1f4dcb70118d474e2b51d1cf2e5)), closes [#12](https://github.com/kirchDev/laravel-notification-delivery/issues/12)


### Bug Fixes

* **gates:** stop re-asking the suppression policy for a deferred channel ([c2e9f9a](https://github.com/kirchDev/laravel-notification-delivery/commit/c2e9f9ac725e468523241aaf05fe94f999d05a8c)), closes [#11](https://github.com/kirchDev/laravel-notification-delivery/issues/11)

## [0.2.0](https://github.com/kirchDev/laravel-notification-delivery/compare/v0.1.1...v0.2.0) (2026-09-13)


### Features

* **events:** dispatch NotificationRead when a notification is marked as read ([f40a025](https://github.com/kirchDev/laravel-notification-delivery/commit/f40a02583653446e019b211bd879314315632716)), closes [#7](https://github.com/kirchDev/laravel-notification-delivery/issues/7)


### Bug Fixes

* **config:** correct the codex policy match examples ([a536141](https://github.com/kirchDev/laravel-notification-delivery/commit/a53614159f29afc8a3f2e289c278b8ebf7d0bcef))


### Documentation

* reconcile the docs tree to the duxt page contract ([acda3b4](https://github.com/kirchDev/laravel-notification-delivery/commit/acda3b4d207303fa1fac811d31ec73cc5241f6c4)), closes [#9](https://github.com/kirchDev/laravel-notification-delivery/issues/9)


### Refactor

* **events:** share the recipient channel through a trait ([56c692e](https://github.com/kirchDev/laravel-notification-delivery/commit/56c692e425e85a66a6bc3bc7e86d841ea2c7dca3)), closes [#7](https://github.com/kirchDev/laravel-notification-delivery/issues/7)

## [0.1.1](https://github.com/kirchDev/laravel-notification-delivery/compare/v0.1.0...v0.1.1) (2026-09-06)


### Bug Fixes

* **gates:** keep a locked channel an explicit available list omits ([e70612c](https://github.com/kirchDev/laravel-notification-delivery/commit/e70612cd0ddfa208111145dd341b4254c4736128))
* **gates:** memoise the delivery decision across the notification's clones ([02354da](https://github.com/kirchDev/laravel-notification-delivery/commit/02354daf6afb3badb06450177af8c368a0004a6a))
* **inbox:** resolve the inbox channel's collaborators per send ([d878d79](https://github.com/kirchDev/laravel-notification-delivery/commit/d878d79b31d0764893a4ab85715437ccf3f290c4))
* **models:** store a renamed morph key column ([4ae9668](https://github.com/kirchDev/laravel-notification-delivery/commit/4ae9668e130f48957314d12db6224ce128257655))


### Documentation

* **agents:** correct the notes the delivery fixes invalidated ([98486d1](https://github.com/kirchDev/laravel-notification-delivery/commit/98486d1ed761c1bbbb132a6a839af1325f2fe5b4))

## 0.1.0 (2026-09-06)


### Features

* add the package skeleton ([2179c6a](https://github.com/kirchDev/laravel-notification-delivery/commit/2179c6af69b603d9aaebc0e2c3f817b2d142ee17))
* **console:** add notification-delivery:prune ([5a64ae2](https://github.com/kirchDev/laravel-notification-delivery/commit/5a64ae209a5d6686b52edc7ece910a1c86dee58c))
* **gates:** add preferences, the gate chain and the suppression policy ([d963d94](https://github.com/kirchDev/laravel-notification-delivery/commit/d963d941faf743a76d489a5834a26b1d41848ee9))
* **inbox:** add typed notifications, the inbox channel and read state ([146cc9b](https://github.com/kirchDev/laravel-notification-delivery/commit/146cc9bcb8edcb3ce2d0e3ac5875bad77b6cd273))
* **models:** add the two tables, their models and the recipient trait ([4a3dbdf](https://github.com/kirchDev/laravel-notification-delivery/commit/4a3dbdf9bc5698989f0f39764af6bda7eb2bd2ea))


### Documentation

* **boost:** add the guideline and the development skill ([804e30a](https://github.com/kirchDev/laravel-notification-delivery/commit/804e30a4b54e3faabbbc6c33ac50f966cd291df3))
* **readme:** compact the landing view ([981385a](https://github.com/kirchDev/laravel-notification-delivery/commit/981385ab3da744dcb59a5eeef95be45095267e7a))
* **readme:** reconcile with the write-readme house style ([0303ed4](https://github.com/kirchDev/laravel-notification-delivery/commit/0303ed4ff4ffafb57647bfb3808f5c373f871f13))
* remove the working brief ([a4c9788](https://github.com/kirchDev/laravel-notification-delivery/commit/a4c97880547b0220e127b34c71dd1f6571dd441f))
* rewrite the meta documents for this package ([62b1456](https://github.com/kirchDev/laravel-notification-delivery/commit/62b1456d47c05fd5c67cad38ad40e818994778f6))
* scaffold the docs tree ([55501c2](https://github.com/kirchDev/laravel-notification-delivery/commit/55501c27916500135a85329d88de94e6ec6d6b5a))


### Chores

* release as 0.1.0 ([6d7acea](https://github.com/kirchDev/laravel-notification-delivery/commit/6d7acea23ccaefbd443f0e6ba96270f7a657c3dd))
