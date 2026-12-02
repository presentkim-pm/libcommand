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

### 메시지와 명령어 표시

#### 메시지

라이브러리의 메시지(`commands.generic.*`)는 영어로 내장되어 있습니다. 이를 번역하려면 `MessageTranslator`를 구현해 명령어에
넘깁니다(`$command->setTranslator()`, 또는 `BaseCommandTrait`을 쓰면 플러그인 클래스에 `MessageTranslatorHolder` 구현).
명령어의 메시지 키는 `commands.<label>.description`, `commands.<label>.<하위 명령>.name`,
`commands.<label>.<하위 명령>.description`, `commands.<label>.<하위 명령>.parameter.<파라미터>` 입니다.

새 기본 메시지 키와 한국어 번역 예시는 다음과 같습니다.

```ini
commands.generic.syntax = 문법 오류: "{%0}>>{%1}<<{%2}" 부분을 확인하세요
commands.generic.help.header = /{%0}의 하위 명령어
commands.generic.help.entry = /{%0} {%1} - {%2}
commands.generic.help.entryNoDescription = /{%0} {%1}
commands.generic.help.empty = 사용할 수 있는 하위 명령어가 없습니다
```

`commands.generic.syntax`의 `{%0}`은 틀린 인자 앞의 글, `{%1}`은 틀린 인자, `{%2}`는 그 뒤의 글입니다.

#### 파라미터 표시 이름

사용법에서 열거형 파라미터는 `<이름: 열거형 이름>`으로 보이는데, 열거형 이름은 클라이언트에 보내는 고유 id
(예: `consoleexporter.mode`)입니다. 표시 이름을 정하면 읽기 쉬운 이름이 대신 나옵니다. 정하지 않으면 파라미터 이름만
보입니다(`<mode>`).

```php
$parameter = (new EnumParameter("mode"))
    ->setEnum($modeEnum)                   // 패킷의 열거형 이름은 그대로 고유합니다
    ->setDisplayName("export-mode");       // /cmd <mode: export-mode>
```

표시 이름은 번역 키여도 됩니다. 명령어의 번역기가 그 키를 알면 플레이어 언어의 문구가, 모르면 입력한 글이 그대로 나옵니다.

#### 인자 없는 명령어

인자 없는 명령어는 파라미터가 없는 `Overload` 하나를 가진 명령어입니다. 다른 명령어와 똑같이 번역된 설명
(`commands.<label>.description`)과 오버로드 병합이 동작하며, 서버의 `[args: text]` 자리표시자가 빈 오버로드로 바뀝니다.
(오버로드가 아예 없는 명령어는 스스로 인자를 해석한다고 보고 자리표시자를 그대로 둡니다.)

```php
$command = $this->getBaseCommand(); // command.yml 의 "reload"
$command->addOverload((new Overload($command))->setHandler(function(CommandSender $sender) : bool{
    $this->reloadConfig();
    $sender->sendMessage("다시 읽었습니다");
    return true;
}));
$this->getServer()->getCommandMap()->register($this->getName(), $command);
```

#### 틀린 인자 위치

인자가 틀리면 파라미터의 메시지(예: `'many'은(는) 유효한 숫자가 아닙니다`), 바닐라처럼 틀린 위치, 사용법 순서로 알려 줍니다.

```
Syntax error: unexpected "many" at "/give steve >>many<< 3"
```

위치는 `commands.generic.syntax` 입니다. 인자가 모자란 경우에는 사용법만 나옵니다.

#### 자동 `help`

`$command->enableHelp()`는 하위 명령(`NamedOverload`)이 있는 명령어에 `help` 하위 명령을 만듭니다. 보낸 사람이 권한을 가진
하위 명령만 사용법과 설명과 함께 나열합니다. 다른 하위 명령을 모두 추가한 뒤에 부르세요. 이름, 별칭, 권한은 다른 하위 명령과
똑같이 정합니다(`command.yml` 의 `children.help`, 권한은 `<label>.cmd.help`). 이미 `help` 라벨의 하위 명령이 있으면 예외가
납니다.

하위 명령의 설명 키는 `commands.<label>.<하위 명령>.description` 입니다(하위 명령은 설정된 이름이 아니라 `children`의 키입니다).

```ini
commands.example.move.description = 플레이어를 이동시킵니다
commands.example.help.description = 하위 명령어를 보여 줍니다
```

설명이 없는 하위 명령은 ` - ...` 없이 나열됩니다.

---

### 자동 완성

#### 다른 플러그인과 병합

서버는 모든 명령어를 자리표시용 오버로드 하나(`args`라는 선택적 원문 텍스트)와 함께 보냅니다. libcommand는 오버로드를 **덮어쓰지
않습니다**. 패킷 안의 `BaseCommand`마다

- 그 자리표시용 오버로드만 지우고, 나머지 오버로드는 그대로 둡니다 (다른 플러그인이나
  [CortexPE/Commando](https://github.com/CortexPE/Commando) 기반 플러그인이 넣은 것도 유지됩니다).
- 아직 없는 오버로드만 추가합니다 (매개변수의 이름, 타입, 플래그, 선택 여부, 접미사, 열거형 이름과 값이 같으면 같은 것으로 봅니다.
  체이닝 플래그는 그대로 유지합니다).
- `BaseCommand`가 아닌 명령어는 건드리지 않습니다.

두 번 병합하거나 순서가 바뀌어도 결과 패킷은 같습니다. 플러그인마다 라이브러리 복사본이 따로 들어 있어 같은 패킷을 각자 고쳐도
문제가 없습니다. CortexPE/Commando와 그 포크는 각 플러그인에 shading되는 virion이라 플러그인으로 감지할 수 없으므로, 이 병합으로 함께
동작합니다.

클라이언트는 고정 열거형(hard enum)을 이름으로 구분합니다. 같은 이름을 값이 다른 열거형이 쓰고 있으면 libcommand의 열거형은
`<이름>#<값의 해시>`로 바뀝니다. 동적(soft) 열거형은 이름으로 값을 갱신하므로 이름을 바꾸지 않습니다. 직접 만드는 열거형은 플러그인 접두사
등으로 겹치지 않는 이름을 쓰세요.

#### 백엔드

`CompletionRegistry::getInstance()->activate($plugin)`은 사용 가능한 `CompletionBackend` 중 우선순위가 가장 높은 것을 처음 한 번
고릅니다. `AvailableCommandsListener::register()`와 `EnumUpdateListener::register()`도 같은 일을 하므로 기존 코드는 그대로 동작합니다.

| 백엔드 | 우선순위 | 사용 조건 |
|--------|--------:|-----------|
| `EasyCommandAutofillBackend` | 100 | [EasyCommandAutofill](https://github.com/jasonw4331/EasyCommandAutofill) 플러그인이 켜져 있고 이 프로토콜에서 동작할 때 |
| `PacketMergeBackend` | 0 | 항상 (기본값: 위의 병합, 동적 열거형은 `UpdateSoftEnumPacket`) |

EasyCommandAutofill은 명령어 목록 전체를 직접 다시 만들기 때문에, 이 백엔드에서는 libcommand가 명령어를 그 플러그인에 넘기고
(`addManualOverride()`, `addSoftEnum()` 등) 패킷은 고치지 않습니다. 플러그인 이름과 메서드로만 접근하므로 클래스 의존성은 없습니다.
맞지 않거나(axolotl-pm 프로토콜에 없는 클래스를 쓰는 옛 버전) 호출이 실패하면 debug 로그를 한 번 남기고 `PacketMergeBackend`를
씁니다. 이 플러그인은 모든 플레이어에게 같은 데이터를 보내므로 명령어 설명을 플레이어별로 번역할 수 없고, 한 번 넘긴 명령어를 뺄 수도
없습니다.

직접 만든 백엔드는 `CompletionBackend`를 구현해 라이브러리를 활성화하기 전에 우선순위와 함께 등록합니다.

```php
$registry = CompletionRegistry::getInstance();
$registry->addBackend(new MyBackend(), 50); // 높을수록 먼저, isAvailable()일 때만 사용
$registry->activate($this);
```

실행 중 실패한 백엔드는 `isAvailable()`이 `false`를 반환하고, 다음 백엔드가 이어받습니다 (등록된 명령어도 넘겨줍니다).

#### 설명 번역

`ClosureMessageTranslator`는 클로저로 `MessageTranslator`를 만듭니다. 번역기가 플레이어에게 `commands.<label>.description`을 알고
있고 패킷의 설명을 다른 곳에서 바꾸지 않았다면, 클라이언트는 번역된 설명을 받습니다 (한 명에게 보내는 패킷만 해당).
[libmultilingual](https://github.com/presentkim-pm/libmultilingual)과 함께 쓰면 다음과 같습니다.

```php
$this->getBaseCommand()->setTranslator(new ClosureMessageTranslator(
    fn(string $id, array $params, ?CommandSender $sender) : ?string => $this->translator->hasKey($id, $sender instanceof Player ? $sender->getLocale() : null)
        ? $this->translator->translate($id, $params, $sender instanceof Player ? $sender->getLocale() : null) : null
));
```

(`MessageTranslatorHolder`의 `getMessageTranslator()`에서 반환해도 됩니다)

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
