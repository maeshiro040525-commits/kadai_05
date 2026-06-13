@extends('layouts.app')

@section('title', '施設設定')

@section('content')
    {{-- 施設設定画面: 一覧更新と新規追加を1画面で扱う。 --}}
    <h1>施設設定</h1>

    @if(session('success'))
        <div class="box">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="box">{{ session('error') }}</div>
    @endif

    {{-- バリデーションエラー表示 --}}
    @if($errors->any())
        <div class="box">
            <p><strong>入力に問題があります：</strong></p>
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- 法人が無いと作れないので案内 --}}
    @if(!$corporate)
        <div class="box">
            <p>法人がまだありません。</p>
            <p class="muted">先に corporates を1件作ってください（今は仮で最初の法人を使っています）。</p>
        </div>
    @else
        <div class="box">
            {{-- 法人情報の表示 --}}
            <p>対象法人：{{ $corporate->name }}（id: {{ $corporate->id }}）</p>
        </div>

        <div class="box">
            {{-- 既存施設の一括編集テーブル --}}
            <h2>施設一覧</h2>

            @if($facilities->isEmpty())
                <p class="muted">まだ施設がありません。下のフォームから追加してください。</p>
            @else
                <form method="POST" action="{{ route('setting.facilities.bulk-update') }}">
                    @csrf
                    @method('PUT')

                    <table border="1" cellpadding="8" cellspacing="0">
                        <thead>
                        <tr>
                            <th>ID</th>
                            <th>園名</th>
                            <th>施設コード</th>
                            <th>地域区分</th>
                            <th>定員</th>
                            <th>分園</th>
                            <th>種別</th>
                            <th>開所</th>
                            <th>閉所</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($facilities as $f)
                            <tr>
                                <td>{{ $f->id }}</td>

                                <td>
                                    <input type="text" name="rows[{{ $f->id }}][name]" value="{{ old('rows.'.$f->id.'.name', $f->name) }}" required>
                                </td>

                                <td>
                                    <input type="text" name="rows[{{ $f->id }}][facility_code]" value="{{ old('rows.'.$f->id.'.facility_code', $f->facility_code ?? '') }}" required>
                                </td>

                                <td>
                                    <input type="text" name="rows[{{ $f->id }}][region_code]" value="{{ old('rows.'.$f->id.'.region_code', $f->region_code ?? '') }}" placeholder="その他地域">
                                </td>

                                <td>
                                    <input type="number" name="rows[{{ $f->id }}][capacity]" value="{{ old('rows.'.$f->id.'.capacity', $f->capacity) }}" min="0" required>
                                </td>

                                <td style="text-align: center;">
                                    <input type="hidden" name="rows[{{ $f->id }}][is_branch]" value="0">
                                    <input type="checkbox" name="rows[{{ $f->id }}][is_branch]" value="1" {{ old('rows.'.$f->id.'.is_branch', $f->is_branch) ? 'checked' : '' }}>
                                </td>

                                <td>
                                    <input type="text" name="rows[{{ $f->id }}][facility_type]" value="{{ old('rows.'.$f->id.'.facility_type', $f->facility_type) }}" required>
                                </td>

                                <td>
                                    <input type="text" name="rows[{{ $f->id }}][open_time]" value="{{ old('rows.'.$f->id.'.open_time', $f->open_time ? substr($f->open_time, 0, 5) : '') }}" placeholder="07:30">
                                </td>

                                <td>
                                    <input type="text" name="rows[{{ $f->id }}][close_time]" value="{{ old('rows.'.$f->id.'.close_time', $f->close_time ? substr($f->close_time, 0, 5) : '') }}" placeholder="19:00">
                                </td>

                                <input type="hidden" name="rows[{{ $f->id }}][address]" value="{{ old('rows.'.$f->id.'.address', $f->address) }}">
                                <input type="hidden" name="rows[{{ $f->id }}][phone_number]" value="{{ old('rows.'.$f->id.'.phone_number', $f->phone_number) }}">
                            </tr>
                        @endforeach
                        </tbody>
                    </table>

                    <div style="margin-top: 12px;">
                        <button type="submit">一覧を更新</button>
                    </div>
                </form>
            @endif
        </div>

        <div class="box">
            {{-- 施設の新規追加フォーム --}}
            <h2>施設を追加</h2>

            <form method="POST" action="{{ route('setting.facilities.store') }}">
                @csrf

                <div class="row">
                    <div>
                        <label>園名（必須）</label>
                        <input type="text" name="name" value="{{ old('name') }}" required>
                    </div>

                    <div>
                        <label>施設コード（必須）</label>
                        <input type="text" name="facility_code" value="{{ old('facility_code') }}" required placeholder="例: FAC001">
                    </div>

                    <div>
                        <label>地域区分（任意：例 その他地域）</label>
                        <input type="text" name="region_code" value="{{ old('region_code') }}" placeholder="その他地域">
                    </div>

                    <div>
                        <label>定員（必須）</label>
                        <input type="number" name="capacity" value="{{ old('capacity', 0) }}" min="0" required>
                    </div>

                    <div>
                        <label>施設種別（必須）</label>
                        <input type="text" name="facility_type" value="{{ old('facility_type', '認可保育園') }}" required>
                    </div>

                    <div>
                        <label>分園</label>
                        <input type="hidden" name="is_branch" value="0">
                        <input type="checkbox" name="is_branch" value="1" {{ old('is_branch') ? 'checked' : '' }}>
                    </div>
                </div>

                <div class="row" style="margin-top: 12px;">
                    <div>
                        <input type="text" id="zipcode" placeholder="郵便番号">
                        <button type="button" id="zip-search">住所自動入力</button>
                        <script>
                            const btn =document.querySelector('#zip-search');
                            btn.addEventListener('click', () => {
                                const zip = document.querySelector('#zipcode').value;
                                fetch(`/api/zipcode/${zip}`)
                                    .then(res => res.json())
                                    .then(data => {
                                        const addr = document.querySelector('input[name="address"]');
                                        addr.value = data.address ?? '見つかりませんでした';
                                    });
                            });

                        </script>
                        <label>住所（任意）</label>
                        <input type="text" name="address" value="{{ old('address') }}">
                    </div>

                    <div>
                        <label>電話番号（任意）</label>
                        <input type="text" name="phone_number" value="{{ old('phone_number') }}">
                    </div>
                </div>

                <div class="row" style="margin-top: 12px;">
                    <div>
                        <label>開所時間（任意：例 07:30）</label>
                        <input type="text" name="open_time" value="{{ old('open_time') }}" placeholder="07:30">
                    </div>

                    <div>
                        <label>閉所時間（任意：例 19:00）</label>
                        <input type="text" name="close_time" value="{{ old('close_time') }}" placeholder="19:00">
                    </div>

                    <div style="align-self: end;">
                        <button type="submit">追加</button>
                    </div>
                </div>
            </form>

            <p class="muted">※いまは「ログインがないので最初の法人に追加」する仮実装です。あとでユーザー法人に紐づけます。</p>
        </div>
    @endif
@endsection
