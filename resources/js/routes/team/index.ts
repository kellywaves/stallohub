import members from './members'
import invitations from './invitations'

const team = {
    members: Object.assign(members, members),
    invitations: Object.assign(invitations, invitations),
}

export default team