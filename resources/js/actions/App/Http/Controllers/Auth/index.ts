import PhoneVerificationController from './PhoneVerificationController'
import SendPhoneVerificationCodeController from './SendPhoneVerificationCodeController'

const Auth = {
    PhoneVerificationController: Object.assign(PhoneVerificationController, PhoneVerificationController),
    SendPhoneVerificationCodeController: Object.assign(SendPhoneVerificationCodeController, SendPhoneVerificationCodeController),
}

export default Auth