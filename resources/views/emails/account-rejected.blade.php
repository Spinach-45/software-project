{{ $user->name }} 您好：

您在「{{ config('app.name') }}」申請的帳號（{{ $user->email }}）已被管理員退回。

退回原因：{{ $user->rejection_reason }}

如有疑問，或補齊資料後想重新申請，請與系辦／系統管理員聯絡。

此信由系統自動寄出，請勿直接回覆。
{{ route('home') }}
