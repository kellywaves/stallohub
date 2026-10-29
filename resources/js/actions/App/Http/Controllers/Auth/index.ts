import PhoneVerificationController from './PhoneVerificationController'
import SendPhoneVerificationCodeController from './SendPhoneVerificationCodeController'
import SendLoginCodeController from './SendLoginCodeController'
import LoginCodeController from './LoginCodeController'
import ForgotPasswordController from './ForgotPasswordController'
import SendPasswordResetCodeController from './SendPasswordResetCodeController'
import PasswordResetCodeController from './PasswordResetCodeController'

const Auth = {
    PhoneVerificationController: Object.assign(PhoneVerificationController, PhoneVerificationController),
    SendPhoneVerificationCodeController: Object.assign(SendPhoneVerificationCodeController, SendPhoneVerificationCodeController),
    SendLoginCodeController: Object.assign(SendLoginCodeController, SendLoginCodeController),
    LoginCodeController: Object.assign(LoginCodeController, LoginCodeController),
    ForgotPasswordController: Object.assign(ForgotPasswordController, ForgotPasswordController),
    SendPasswordResetCodeController: Object.assign(SendPasswordResetCodeController, SendPasswordResetCodeController),
    PasswordResetCodeController: Object.assign(PasswordResetCodeController, PasswordResetCodeController),
}

export default Auth