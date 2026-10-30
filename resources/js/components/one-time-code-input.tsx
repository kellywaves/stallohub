import { REGEXP_ONLY_DIGITS } from 'input-otp';
import { useState } from 'react';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { OTP_MAX_LENGTH } from '@/hooks/use-two-factor-auth';

type Props = {
    name?: string;
    disabled?: boolean;
    autoFocus?: boolean;
};

export default function OneTimeCodeInput({
    name = 'code',
    disabled,
    autoFocus = true,
}: Props) {
    const [value, setValue] = useState('');

    return (
        <InputOTP
            name={name}
            maxLength={OTP_MAX_LENGTH}
            value={value}
            onChange={setValue}
            disabled={disabled}
            pattern={REGEXP_ONLY_DIGITS}
            inputMode="numeric"
            autoComplete="one-time-code"
            autoFocus={autoFocus}
        >
            <InputOTPGroup>
                {Array.from({ length: OTP_MAX_LENGTH }, (_, index) => (
                    <InputOTPSlot key={index} index={index} />
                ))}
            </InputOTPGroup>
        </InputOTP>
    );
}
