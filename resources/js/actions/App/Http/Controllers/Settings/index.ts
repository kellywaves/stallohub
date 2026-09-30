import ProfileController from './ProfileController'
import SecurityController from './SecurityController'
import BusinessController from './BusinessController'
import PayoutController from './PayoutController'

const Settings = {
    ProfileController: Object.assign(ProfileController, ProfileController),
    SecurityController: Object.assign(SecurityController, SecurityController),
    BusinessController: Object.assign(BusinessController, BusinessController),
    PayoutController: Object.assign(PayoutController, PayoutController),
}

export default Settings