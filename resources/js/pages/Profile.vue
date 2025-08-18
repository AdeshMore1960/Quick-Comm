<template>
    <div class="profile-page">
        <h2 class="page-title">My Profile</h2>

        <form @submit.prevent="updateProfile" class="profile-form">
            <!-- Name -->
            <div class="form-group">
                <label>Name</label>
                <input v-model="form.name" type="text" placeholder="Enter your name" />
            </div>

            <!-- Email -->
            <div class="form-group">
                <label>Email</label>
                <input v-model="form.email" type="email" placeholder="Enter your email" />
            </div>

            <!-- Phone -->
            <div class="form-group">
                <label>Phone</label>
                <input v-model="form.phone" type="text" placeholder="Enter phone number" />
            </div>

            <!-- Gender -->
            <div class="form-group">
                <label>Gender</label>
                <select v-model="form.gender">
                    <option value="">Select</option>
                    <option value="male">Male</option>
                    <option value="female">Female</option>
                    <option value="other">Other</option>
                </select>
            </div>

            <!-- DOB -->
            <div class="form-group">
                <label>Date of Birth</label>
                <input v-model="form.dob" type="date" />
            </div>

            <!-- Address -->
            <div class="form-group">
                <label>Address</label>
                <input v-model="form.address" type="text" placeholder="Street address" />
            </div>

            <!-- City / State / Country -->
            <div class="form-row">
                <div class="form-group">
                    <label>City</label>
                    <input v-model="form.city" type="text" />
                </div>
                <div class="form-group">
                    <label>State</label>
                    <input v-model="form.state" type="text" />
                </div>
                <div class="form-group">
                    <label>Country</label>
                    <input v-model="form.country" type="text" />
                </div>
            </div>

            <!-- Postal Code -->
            <div class="form-group">
                <label>Postal Code</label>
                <input v-model="form.postal_code" type="text" />
            </div>

            <!-- Password -->
            <div class="form-group">
                <label>New Password</label>
                <input v-model="form.password" type="password" placeholder="Leave blank if unchanged" />
            </div>
            <div class="form-group">
                <label>Confirm Password</label>
                <input v-model="form.password_confirmation" type="password" placeholder="Confirm new password" />
            </div>

            <!-- Submit -->
            <div class="buttons">
                <button type="submit" class="btn-submit">Save Changes</button>
                <button @click="handleLogout" class="btn-submit">Logout</button>
            </div>
        </form>
    </div>
</template>

<script>
import axios from "axios";

export default {
    name: "Profile",
    data() {
        return {
            form: {
                name: "",
                email: "",
                phone: "",
                gender: "",
                dob: "",
                address: "",
                city: "",
                state: "",
                country: "",
                postal_code: "",
                password: "",
                password_confirmation: "",
            },
        };
    },
    mounted() {
        this.fetchProfile();
    },
    methods: {
        async fetchProfile() {
            try {
                const res = await axios.get("http://localhost:8000/api/profile", {
                    headers: { Authorization: `Bearer ${localStorage.getItem("token")}` },
                });

                // Fill the form with data from backend
                this.form = {
                    ...this.form,
                    name: res.data.name || "",
                    email: res.data.email || "",
                    phone: res.data.phone || "",
                    gender: res.data.gender || "",
                    dob: res.data.dob ? res.data.dob.substring(0, 10) : "", // format date
                    address: res.data.address || "",
                    city: res.data.city || "",
                    state: res.data.state || "",
                    country: res.data.country || "",
                    postal_code: res.data.postal_code || "",
                    password: "",
                    password_confirmation: "",
                };
            } catch (error) {
                console.error("Failed to fetch profile", error);
            }
        },
        async updateProfile() {
            try {
                await axios.put("http://localhost:8000/api/profile", this.form, {
                    headers: { Authorization: `Bearer ${localStorage.getItem("token")}` },
                });
                alert("Profile updated successfully!");
            } catch (error) {
                console.error("Update failed", error.response?.data || error);
                alert("Failed to update profile!");
            }
        },
        async handleLogout() {
            try {
                await axios.post(
                    "http://localhost:8000/api/logout",
                    {},
                    {
                        headers: {
                            Authorization: `Bearer ${localStorage.getItem("token")}`,
                        },
                    }
                );
            } catch (error) {
                console.error("Logout failed", error);
            } finally {
                localStorage.removeItem("token");
                localStorage.removeItem("role");
                this.$router.push("/login");
            }
        },
    },
};
</script>

<style scoped>
.profile-page {
    max-width: 700px;
    margin: 40px auto;
    padding: 30px;
    background: #fff;
    border-radius: 12px;
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.08);
}

.page-title {
    text-align: center;
    color: #ff4d4f;
    margin-bottom: 30px;
    font-size: 24px;
    font-weight: bold;
}

.profile-form {
    display: flex;
    flex-direction: column;
    gap: 18px;
}

.form-group {
    display: flex;
    flex-direction: column;
}

.form-row {
    display: flex;
    gap: 15px;
    flex-wrap: wrap;
}

.form-row .form-group {
    flex: 1;
    min-width: 200px;
}

label {
    font-weight: 600;
    margin-bottom: 6px;
    color: #444;
}

input,
select {
    padding: 10px 12px;
    border: 1px solid #ccc;
    border-radius: 6px;
    font-size: 14px;
    outline: none;
    transition: border 0.2s;
}

input:focus,
select:focus {
    border-color: #ff4d4f;
}

.buttons {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    margin-top: 20px;
}

.btn-submit {
    flex: 1;
    text-align: center;
    background: #ff4d4f;
    color: #fff;
    font-weight: bold;
    padding: 12px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    transition: background 0.2s;
}

.btn-submit:hover {
    background: #e04345;
}
</style>
