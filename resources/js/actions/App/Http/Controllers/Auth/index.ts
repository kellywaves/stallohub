import PhoneVerificationController from './PhoneVerificationController'
import SendPhoneVerificationCodeController from './SendPhoneVerificationCodeController'
import SendLoginCodeController from './SendLoginCodeController'
import LoginCodeController from './LoginCodeController'

const Auth = {
    PhoneVerificationController: Object.assign(PhoneVerificationController, PhoneVerificationController),
    SendPhoneVerificationCodeController: Object.assign(SendPhoneVerificationCodeController, SendPhoneVerificationCodeController),
    SendLoginCodeController: Object.assign(SendLoginCodeController, SendLoginCodeController),
    LoginCodeController: Object.assign(LoginCodeController, LoginCodeController),
}

export default Auth