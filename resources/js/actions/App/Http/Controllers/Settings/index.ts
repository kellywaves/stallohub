import ProfileController from './ProfileController'
import PhoneChangeController from './PhoneChangeController'
import SecurityController from './SecurityController'
import BusinessController from './BusinessController'
import PayoutController from './PayoutController'
import SenderIdController from './SenderIdController'

const Settings = {
    ProfileController: Object.assign(ProfileController, ProfileController),
    PhoneChangeController: Object.assign(PhoneChangeController, PhoneChangeController),
    SecurityController: Object.assign(SecurityController, SecurityController),
    BusinessController: Object.assign(BusinessController, BusinessController),
    PayoutController: Object.assign(PayoutController, PayoutController),
    SenderIdController: Object.assign(SenderIdController, SenderIdController),
}

export default Settings