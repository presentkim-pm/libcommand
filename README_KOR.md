<!-- PROJECT BADGES -->
<div align="center">

[![Packagist][packagist-badge]][packagist-url]
[![CI][ci-badge]][ci-url]
[![Stars][stars-badge]][stars-url]
[![License][license-badge]][license-url]

</div>


<!-- PROJECT LOGO -->
<br />
<div align="center">
  <img src="https://raw.githubusercontent.com/presentkim-pm/libcommand/main/assets/icon.png" alt="Logo" width="80" height="80"/>
  <h3>libcommand</h3>
  <p align="center">
    PocketMine-MP를 위한 명령어 라이브러리: 타입이 있는 매개변수, 오버로드, 하위 명령어, 클라이언트 자동 완성.

[Packagist][packagist-url] · [Changelog](CHANGELOG.md) · [Report a bug][issues-url] · [Request a feature][issues-url]

  </p>
</div>



### 개요

- **기능**
  - 명령어를 `$args`를 직접 파싱하는 대신 타입이 있는 **매개변수(Parameter)** 들의 **오버로드(Overload)** 로 설명합니다.
  - 클라이언트에 매개변수(타입, 열거형, 선택 여부)를 알려 자동 완성과 검증을 지원합니다.
  - 명령어와 하위 명령어의 이름, 별칭, 기본 권한을 설정할 수 있습니다 (`command.yml`).
  - 메시지를 번역할 수 있습니다.
- **주요 개념**
  - `BaseCommand`, `Overload` / `NamedOverload` (하위 명령어), `Parameter`, `Enum` / `EnumFactory`, `Constraint`, `MessageTranslator`

---

### 설치 및 요구 사항

- **서버**: [axolotl-pm/PocketMine-MP](https://github.com/axolotl-pm/PocketMine-MP) `5.51` 이상 (BedrockProtocol 64), PHP `8.4` 이상
- **설치**: 플러그인에서 `composer require presentkim/libcommand`.
  릴리스 때 [plugin-template](https://github.com/presentkim-pm/plugin-template) 빌드가 네임스페이스를 바꿔 phar에 포함합니다.
- **이전 버전**: 원본 [pmmp/PocketMine-MP](https://github.com/pmmp/PocketMine-MP)용 Poggit virion은
  [`legacy/pmmp-5.44`](https://github.com/presentkim-pm/libcommand/tree/legacy/pmmp-5.44) 브랜치에 있습니다.
- **개발**: `composer install` 후 `composer test`

사용 예시는 [영어 README](README.md#quick-start)를 참고하세요.

---

### 라이센스

이 프로젝트는 **MIT License** 라이센스 조건에 따라 라이센스가 부여됩니다. 자세한 내용은 [LICENSE][license-url]를 확인하세요.

-----

[author-discord]: https://discordapp.com/users/345772340279508993

[packagist-badge]: https://img.shields.io/packagist/v/presentkim/libcommand.svg?style=for-the-badge

[packagist-url]: https://packagist.org/packages/presentkim/libcommand

[ci-badge]: https://img.shields.io/github/actions/workflow/status/presentkim-pm/libcommand/ci.yml?branch=main&style=for-the-badge&label=CI

[ci-url]: https://github.com/presentkim-pm/libcommand/actions/workflows/ci.yml

[stars-badge]: https://img.shields.io/github/stars/presentkim-pm/libcommand.svg?style=for-the-badge

[stars-url]: https://github.com/presentkim-pm/libcommand/stargazers

[license-badge]: https://img.shields.io/github/license/presentkim-pm/libcommand.svg?style=for-the-badge

[license-url]: https://github.com/presentkim-pm/libcommand/blob/main/LICENSE

[issues-url]: https://github.com/presentkim-pm/libcommand/issues
